<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Prize;
use App\Models\Ticket;
use App\Models\Winner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RaffleController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeRaffle($request);

        $raffles = [
            'gift' => $this->raffleSummary('gift'),
            'grand' => $this->raffleSummary('grand'),
        ];
        $currentWinner = $this->pendingWinner();
        $activeRaffleType = $currentWinner?->raffle_type ?? $this->activeRaffleType($raffles);

        return view('raffle', [
            'present' => Attendance::count(),
            'raffles' => $raffles,
            'activeRaffleType' => $activeRaffleType,
            'activeRaffle' => $raffles[$activeRaffleType],
            'winners' => Winner::with(['employee', 'prizeRecord'])->latest('id')->get(),
            'currentWinner' => $currentWinner?->load('employee'),
        ]);
    }

    public function preview()
    {
        return view('raffle-preview', ['initialState' => $this->previewStateData()]);
    }

    public function previewState()
    {
        return response()->json($this->previewStateData());
    }

    public function drawEmployee(Request $request)
    {
        $this->authorizeRaffle($request);

        $result = DB::transaction(function () {
            if (Winner::where('prize', 'Pending')->exists()) {
                return ['error' => 'Finish the active raffle draw before selecting another employee.'];
            }

            $raffles = [
                'gift' => $this->raffleSummary('gift'),
                'grand' => $this->raffleSummary('grand'),
            ];
            $raffleType = $this->activeRaffleType($raffles);
            $availablePrize = Prize::where('raffle_type', $raffleType)
                ->whereDoesntHave('winners')
                ->orderBy('number')
                ->lockForUpdate()
                ->first();

            if (! $availablePrize) {
                return ['error' => "No unclaimed {$raffleType} raffle numbers are available."];
            }

            $employee = $this->eligibleEmployees($raffleType)
                ->inRandomOrder()
                ->lockForUpdate()
                ->first();

            if (! $employee) {
                return ['winner' => null, 'raffleType' => $raffleType];
            }

            return ['winner' => Winner::create([
                'employee_id' => $employee->id,
                'raffle_type' => $raffleType,
                'prize' => 'Pending',
            ])];
        });

        if (isset($result['error'])) {
            return redirect('/raffle')->withErrors($result['error']);
        }

        if (! $result['winner']) {
            $message = Attendance::count() === 0
                ? 'No employees are checked in yet. Check in employees before spinning the employee wheel.'
                : "All checked-in employees have already been selected for the {$result['raffleType']} raffle.";

            return redirect('/raffle')->withErrors($message);
        }

        $label = $this->raffleLabel($result['winner']->raffle_type);

        return redirect('/raffle')->with('ok', "{$label} employee selected. Spin for a raffle number.");
    }

    public function drawPrize(Request $request)
    {
        $this->authorizeRaffle($request);
        $pendingWinner = $this->pendingWinner();

        if (! $pendingWinner) {
            return redirect('/raffle')->withErrors('Select an employee before spinning for a raffle number.');
        }

        $result = DB::transaction(function () use ($pendingWinner) {
            $winner = Winner::query()->lockForUpdate()->find($pendingWinner->id);
            if (! $winner || $winner->prize !== 'Pending' || $winner->prize_id) {
                return ['error' => 'This raffle draw has already been completed.'];
            }

            $prize = Prize::where('raffle_type', $winner->raffle_type)
                ->whereDoesntHave('winners')
                ->inRandomOrder()
                ->lockForUpdate()
                ->first();

            if (! $prize) {
                return ['error' => "No unclaimed {$winner->raffle_type} raffle numbers are available."];
            }

            $winner->update([
                'prize_id' => $prize->id,
                'prize' => '#'.$prize->number,
            ]);

            return ['winner' => $winner->fresh(), 'prize' => $prize];
        });

        if (isset($result['error'])) {
            return redirect('/raffle')->withErrors($result['error']);
        }

        $label = $this->raffleLabel($result['winner']->raffle_type);
        $number = $result['prize']->number;

        return redirect('/raffle')->with('ok', "{$label} number #{$number} selected.");
    }

    public function storePrize(Request $request)
    {
        $this->authorizeRaffle($request);
        $data = $request->validate([
            'raffle_type' => 'required|in:gift,grand',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($data['raffle_type'] === 'gift' && Winner::where('raffle_type', 'grand')->exists()) {
            return back()->withErrors('Gift raffle numbers cannot be added after the grand raffle has started.');
        }

        $remaining = (int) $data['quantity'];
        $raffleType = $data['raffle_type'];

        DB::transaction(function () use ($remaining, $raffleType) {
            $nextNumber = (int) Prize::where('raffle_type', $raffleType)
                ->lockForUpdate()
                ->max('number') + 1;
            $timestamp = now();

            while ($remaining > 0) {
                $batchSize = min($remaining, 500);
                $rows = [];
                for ($offset = 0; $offset < $batchSize; $offset++) {
                    $rows[] = [
                        'raffle_type' => $raffleType,
                        'number' => $nextNumber++,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }
                DB::table('prizes')->insert($rows);
                $remaining -= $batchSize;
            }
        });

        $quantity = (int) $data['quantity'];
        $unit = $quantity === 1 ? 'number' : 'numbers';
        $label = $this->raffleLabel($raffleType);

        return back()->with('ok', "Added {$quantity} {$label} {$unit}.");
    }

    public function destroyPrize(Request $request, Prize $prize)
    {
        $this->authorizeRaffle($request);
        if (! $this->passwordMatches($request)) {
            return back()
                ->withErrors(['password' => 'The password is incorrect.'])
                ->with('delete_confirmation', [
                    'url' => route('raffle.prizes.destroy', $prize),
                    'label' => $this->raffleLabel($prize->raffle_type)." number #{$prize->number}",
                ]);
        }

        if ($prize->winners()->exists()) {
            return back()->withErrors('This raffle number cannot be deleted because it is assigned to an active or completed draw.');
        }

        $label = $this->raffleLabel($prize->raffle_type);
        $prize->delete();

        return back()->with('ok', "{$label} number deleted.");
    }

    public function reset(Request $request)
    {
        $this->authorizeRaffle($request);

        $options = [
            'delete_employees' => $request->boolean('delete_employees'),
            'delete_gift_pool' => $request->boolean('delete_gift_pool'),
            'delete_grand_pool' => $request->boolean('delete_grand_pool'),
        ];

        $validator = Validator::make($request->all(), [
            'password' => 'required|string',
            'delete_employees' => 'sometimes|boolean',
            'delete_gift_pool' => 'sometimes|boolean',
            'delete_grand_pool' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->with('reset_confirmation', $options);
        }

        if (! $this->passwordMatches($request)) {
            return back()
                ->withErrors(['password' => 'The password is incorrect.'])
                ->with('reset_confirmation', $options);
        }

        DB::transaction(function () use ($options) {
            Winner::query()->delete();
            Attendance::query()->delete();

            if ($options['delete_employees']) {
                Ticket::query()->delete();
                Employee::query()->delete();
            }

            if ($options['delete_gift_pool']) {
                Prize::where('raffle_type', 'gift')->delete();
            }

            if ($options['delete_grand_pool']) {
                Prize::where('raffle_type', 'grand')->delete();
            }
        });

        $message = 'Attendance and both raffle results have been reset.';
        if ($options['delete_employees']) {
            $message .= ' All employees and their linked QR tickets were deleted.';
        }
        if ($options['delete_gift_pool']) {
            $message .= ' The Gift raffle number pool was deleted.';
        }
        if ($options['delete_grand_pool']) {
            $message .= ' The Grand raffle number pool was deleted.';
        }
        if (! $options['delete_gift_pool'] && ! $options['delete_grand_pool']) {
            $message .= ' Configured raffle number pools were kept.';
        }

        return back()->with('ok', $message);
    }

    private function pendingWinner(): ?Winner
    {
        return Winner::where('prize', 'Pending')->latest('id')->first();
    }

    private function previewStateData(): array
    {
        $winner = Winner::with(['employee', 'prizeRecord'])->latest('id')->first();
        $raffles = [
            'gift' => $this->raffleSummary('gift'),
            'grand' => $this->raffleSummary('grand'),
        ];
        $activeRaffleType = $this->activeRaffleType($raffles);
        $displayRaffleType = $winner?->raffle_type ?? $activeRaffleType;

        return [
            'winnerId' => $winner?->id,
            'employeeName' => $winner?->employee?->name,
            'number' => $winner?->prizeRecord?->number,
            'pending' => $winner?->prize === 'Pending',
            'raffleType' => $displayRaffleType,
            'raffleLabel' => $this->raffleLabel($displayRaffleType),
            'activeRaffleType' => $activeRaffleType,
            'activeRaffleLabel' => $this->raffleLabel($activeRaffleType),
            'availableEmployees' => $this->eligibleEmployees($activeRaffleType)
                ->orderBy('name')
                ->pluck('name')
                ->values(),
            'numberCeiling' => (int) (Prize::where('raffle_type', $displayRaffleType)->max('number') ?? 0),
        ];
    }

    private function raffleSummary(string $raffleType): array
    {
        return [
            'type' => $raffleType,
            'label' => $this->raffleLabel($raffleType),
            'prizes' => Prize::withCount('winners')
                ->where('raffle_type', $raffleType)
                ->orderBy('number')
                ->get(),
            'prizeCount' => Prize::where('raffle_type', $raffleType)->count(),
            'availablePrizeCount' => Prize::where('raffle_type', $raffleType)
                ->whereDoesntHave('winners')
                ->count(),
            'eligibleCount' => $this->eligibleEmployees($raffleType)->count(),
            'completedCount' => Winner::where('raffle_type', $raffleType)
                ->where('prize', '!=', 'Pending')
                ->count(),
        ];
    }

    private function activeRaffleType(?array $raffles = null): string
    {
        if ($pendingWinner = $this->pendingWinner()) {
            return $pendingWinner->raffle_type;
        }

        $raffles ??= [
            'gift' => $this->raffleSummary('gift'),
            'grand' => $this->raffleSummary('grand'),
        ];

        return $raffles['gift']['availablePrizeCount'] > 0 && $raffles['gift']['eligibleCount'] > 0
            ? 'gift'
            : 'grand';
    }

    private function eligibleEmployees(string $raffleType): Builder
    {
        return Employee::query()
            ->whereHas('attendance')
            ->whereDoesntHave('winners', fn (Builder $query) => $query->where('raffle_type', $raffleType));
    }

    private function raffleLabel(string $raffleType): string
    {
        return $raffleType === 'gift' ? 'Gift raffle' : 'Grand raffle';
    }

    private function authorizeRaffle(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['admin', 'staff'], true), 403);
    }
}
