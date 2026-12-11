<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, Employee, Prize, Winner};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RaffleController extends Controller
{
    public function index(Request $r) {
        $this->authorizeRaffle($r);
        $currentWinner = $r->session()->get('raffle_winner_id')
            ? Winner::with(['employee', 'prizeRecord'])->find($r->session()->get('raffle_winner_id'))
            : null;

        if ($currentWinner && $currentWinner->prize !== 'Pending') {
            $r->session()->forget('raffle_winner_id');
            $currentWinner = null;
        }

        return view('raffle', [
            'present' => Attendance::count(),
            'eligibleCount' => Employee::has('attendance')->doesntHave('winner')->count(),
            'winners' => Winner::with('employee')->latest('id')->get(),
            'prizes' => Prize::orderBy('id')->get(),
            'currentWinner' => $currentWinner,
        ]);
    }

    public function drawEmployee(Request $r)
    {
        $this->authorizeRaffle($r);
        if ($r->session()->has('raffle_winner_id')) {
            return redirect('/raffle')->withErrors('Finish the current prize draw first.');
        }
        if (!Prize::whereDoesntHave('winners')->exists()) {
            return redirect('/raffle')->withErrors('No unclaimed prizes are available.');
        }

        $winner = DB::transaction(function () {
            $employee = Employee::has('attendance')
                ->doesntHave('winner')
                ->inRandomOrder()
                ->lockForUpdate()
                ->first();

            return $employee
                ? Winner::create(['employee_id' => $employee->id, 'prize' => 'Pending'])
                : null;
        });

        if (!$winner) {
            $message = Attendance::count() === 0
                ? 'No employees are checked in yet. Check in employees before spinning the employee wheel.'
                : 'All checked-in employees have already been selected.';

            return redirect('/raffle')->withErrors($message);
        }

        $r->session()->put('raffle_winner_id', $winner->id);

        return redirect('/raffle')->with('ok', 'Employee selected. The employee can now spin for a prize number.');
    }

    public function drawPrize(Request $r)
    {
        $this->authorizeRaffle($r);
        $winner = $this->pendingWinner($r);
        if (!$winner) {
            return redirect('/raffle')->withErrors('Select an employee before spinning for a prize.');
        }
        if ($winner->prize_id) {
            return redirect('/raffle')->withErrors('A prize number has already been selected. Reveal it to finish this draw.');
        }

        $prize = DB::transaction(function () use ($winner) {
            $prize = Prize::whereDoesntHave('winners')
                ->inRandomOrder()
                ->lockForUpdate()
                ->first();
            if ($prize) {
                $winner->update(['prize_id' => $prize->id]);
                return $prize;
            }

            return null;
        });

        if (!$prize) {
            return redirect('/raffle')->withErrors('No unclaimed prizes are available.');
        }

        return redirect('/raffle')->with('ok', 'Prize number selected. Reveal the prize name when ready.');
    }

    public function revealPrize(Request $r)
    {
        $this->authorizeRaffle($r);
        $winner = $this->pendingWinner($r);
        if (!$winner || !$winner->prize_id) {
            return redirect('/raffle')->withErrors('Spin for a prize number before revealing its name.');
        }

        $winner->loadMissing('prizeRecord');
        if (!$winner->prizeRecord) {
            return redirect('/raffle')->withErrors('The selected prize is no longer available.');
        }

        $winner->update(['prize' => $winner->prizeRecord->name]);
        $r->session()->forget('raffle_winner_id');

        return redirect('/raffle')->with('ok', "Prize revealed: {$winner->prizeRecord->name}. Spin again to select the next employee.");
    }

    public function storePrize(Request $r)
    {
        abort_unless($r->user()->role === 'admin', 403);
        $data = $r->validate(['name' => 'required|string|max:100']);
        Prize::create($data);

        return back()->with('ok', 'Prize added to the numbered prize list.');
    }

    private function pendingWinner(Request $r): ?Winner
    {
        $winnerId = $r->session()->get('raffle_winner_id');
        if (!$winnerId) {
            return null;
        }

        $winner = Winner::with('prizeRecord')->find($winnerId);
        if (!$winner || $winner->prize !== 'Pending') {
            $r->session()->forget('raffle_winner_id');
            return null;
        }

        return $winner;
    }

    private function authorizeRaffle(Request $r): void
    {
        abort_unless(in_array($r->user()->role, ['admin', 'staff'], true), 403);
    }
}
