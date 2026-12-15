<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, Employee, Prize, Winner};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RaffleController extends Controller
{
    public function index(Request $r) {
        $this->authorizeRaffle($r);
        $currentWinner = Winner::with('employee')
            ->where('prize', 'Pending')
            ->latest('id')
            ->first();

        return view('raffle', [
            'present' => Attendance::count(),
            'eligibleCount' => Employee::has('attendance')->doesntHave('winner')->count(),
            'winners' => Winner::with('employee')->latest('id')->get(),
            'prizes' => Prize::withCount('winners')->orderBy('id')->get(),
            'availablePrizeCount' => Prize::whereDoesntHave('winners')->count(),
            'currentWinner' => $currentWinner,
        ]);
    }

    public function preview(Request $r)
    {
        $this->authorizeRaffle($r);

        return view('raffle-preview', ['initialState' => $this->previewStateData()]);
    }

    public function previewState(Request $r)
    {
        $this->authorizeRaffle($r);

        return response()->json($this->previewStateData());
    }

    public function drawEmployee(Request $r)
    {
        $this->authorizeRaffle($r);
        $result = DB::transaction(function () {
            $availablePrize = Prize::whereDoesntHave('winners')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$availablePrize) {
                return ['error' => 'No unclaimed raffle numbers are available.'];
            }

            if (Winner::where('prize', 'Pending')->exists()) {
                return ['error' => 'Finish the active raffle draw before selecting another employee.'];
            }

            $employee = Employee::has('attendance')
                ->doesntHave('winner')
                ->inRandomOrder()
                ->lockForUpdate()
                ->first();

            if (!$employee) {
                return ['winner' => null];
            }

            return ['winner' => Winner::create([
                'employee_id' => $employee->id,
                'prize' => 'Pending',
            ])];
        });

        if (isset($result['error'])) {
            return redirect('/raffle')->withErrors($result['error']);
        }

        $winner = $result['winner'];
        if (!$winner) {
            $message = Attendance::count() === 0
                ? 'No employees are checked in yet. Check in employees before spinning the employee wheel.'
                : 'All checked-in employees have already been selected.';

            return redirect('/raffle')->withErrors($message);
        }

        return redirect('/raffle')->with('ok', 'Employee selected. The employee can now spin for a raffle number.');
    }

    public function drawPrize(Request $r)
    {
        $this->authorizeRaffle($r);
        $winner = $this->pendingWinner();
        if (!$winner) {
            return redirect('/raffle')->withErrors('Select an employee before spinning for a prize.');
        }
        if ($winner->prize_id) {
            return redirect('/raffle')->withErrors('A raffle number has already been selected for this employee.');
        }

        $result = DB::transaction(function () use ($winner) {
            $winner = Winner::query()->lockForUpdate()->find($winner->id);
            if (!$winner || $winner->prize !== 'Pending' || $winner->prize_id) {
                return ['error' => 'This raffle draw has already been completed.'];
            }

            $prize = Prize::whereDoesntHave('winners')
                ->inRandomOrder()
                ->lockForUpdate()
                ->first();
            if (!$prize) {
                return ['error' => 'No unclaimed raffle numbers are available.'];
            }

            $winner->update([
                'prize_id' => $prize->id,
                'prize' => '#'.$prize->id,
            ]);

            return ['prize' => $prize];
        });

        if (isset($result['error'])) {
            return redirect('/raffle')->withErrors($result['error']);
        }

        $prize = $result['prize'];

        return redirect('/raffle')->with('ok', "Raffle number {$prize->id} selected. Spin again to select the next employee.");
    }

    public function storePrize(Request $r)
    {
        $this->authorizeRaffle($r);
        $data = $r->validate(['quantity' => 'required|integer|min:1']);
        $remaining = (int) $data['quantity'];

        DB::transaction(function () use ($remaining) {
            $timestamp = now();
            while ($remaining > 0) {
                $batchSize = min($remaining, 500);
                $rows = array_fill(0, $batchSize, [
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
                DB::table('prizes')->insert($rows);
                $remaining -= $batchSize;
            }
        });

        $quantity = (int) $data['quantity'];
        $unit = $quantity === 1 ? 'number' : 'numbers';
        return back()->with('ok', "Added {$quantity} raffle {$unit}.");
    }

    public function destroyPrize(Request $r, Prize $prize)
    {
        $this->authorizeRaffle($r);
        if (!$this->passwordMatches($r)) {
            return back()
                ->withErrors(['password' => 'The password is incorrect.'])
                ->with('delete_confirmation', [
                    'url' => route('raffle.prizes.destroy', $prize),
                    'label' => "raffle number #{$prize->id}",
                ]);
        }

        if ($prize->winners()->exists()) {
            return back()->withErrors('This raffle number cannot be deleted because it is assigned to an active or completed draw.');
        }

        $prize->delete();

        return back()->with('ok', 'Raffle number deleted.');
    }

    private function pendingWinner(): ?Winner
    {
        return Winner::where('prize', 'Pending')->latest('id')->first();
    }

    private function previewStateData(): array
    {
        $winner = Winner::with('employee')->latest('id')->first();

        return [
            'winnerId' => $winner?->id,
            'employeeName' => $winner?->employee?->name,
            'number' => $winner?->prize_id,
            'pending' => $winner?->prize === 'Pending',
            'availableEmployees' => Employee::has('attendance')
                ->doesntHave('winner')
                ->orderBy('name')
                ->pluck('name')
                ->values(),
            'numberCeiling' => (int) (Prize::max('id') ?? 0),
        ];
    }

    private function authorizeRaffle(Request $r): void
    {
        abort_unless(in_array($r->user()->role, ['admin', 'staff'], true), 403);
    }
}
