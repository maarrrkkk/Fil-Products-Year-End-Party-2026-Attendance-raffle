<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, Employee, Ticket};
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function scan(Request $r) {
        $q = trim((string) $r->query('q'));
        $matches = collect(); $method = 'manual';
        if ($q !== '') {
            $ticket = Ticket::where('token', $q)->orWhere('pin', $q)->first();
            if ($ticket) {
                $method = $ticket->token === $q ? 'scan' : 'pin';
                $matches = Employee::whereKey($ticket->employee_id)->get();
            } else {
                $matches = Employee::where('employee_no', $q)->orWhere('name', 'like', "%$q%")->limit(20)->get();
            }
            $matches->load('attendance.scanner');
        }
        return view('scan', compact('q', 'matches', 'method'));
    }
    public function confirm(Request $r) {
        $d = $r->validate(['employee_id' => 'required|exists:employees,id', 'method' => 'required|in:scan,pin,manual']);
        try {
            Attendance::create($d + ['scanned_by' => $r->user()->id]);
        } catch (UniqueConstraintViolationException) {
            return redirect('/scan')->withErrors('Already checked in.');
        }
        return redirect('/scan')->with('ok', Employee::find($d['employee_id'])->name . ' is marked present.');
    }
}
