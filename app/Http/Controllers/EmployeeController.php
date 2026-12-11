<?php
namespace App\Http\Controllers;

use App\Models\{Employee, Ticket};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class EmployeeController extends Controller
{
    public function index() {
        return view('employees', ['employees' => Employee::with('ticket', 'attendance')->orderBy('branch')->orderBy('name')->get()]);
    }
    public function store(Request $r) {
        $d = $r->validate(['employee_no' => 'required|max:50', 'name' => 'required|max:100', 'branch' => 'required|max:100']);
        Employee::updateOrCreate(['employee_no' => $d['employee_no'], 'branch' => $d['branch']], ['name' => $d['name']]);
        return back()->with('ok', 'Employee saved.');
    }
    public function import(Request $r) {
        $r->validate(['csv' => 'required|file|mimes:csv,txt|max:2048']);
        $f = fopen($r->file('csv')->getRealPath(), 'r');
        fgetcsv($f); // header row: employee_no,name,branch
        $saved = $skipped = 0;
        while (($row = fgetcsv($f)) !== false) {
            [$no, $name, $branch] = array_map('trim', array_pad($row, 3, ''));
            if ($no === '' || $name === '' || $branch === '') { $skipped++; continue; }
            Employee::updateOrCreate(['employee_no' => $no, 'branch' => $branch], ['name' => $name]);
            $saved++;
        }
        fclose($f);
        return back()->with('ok', "$saved saved, $skipped skipped.");
    }
    public function generate(Employee $employee) {
        $this->ticket($employee);
        return back()->with('ok', "QR ready for {$employee->name}.");
    }
    public function generateAll() {
        Employee::doesntHave('ticket')->get()->each(fn ($e) => $this->ticket($e));
        return back()->with('ok', 'All employees have a QR ticket.');
    }
    public function pdf(Request $r) {
        $list = Employee::with('ticket')->has('ticket')
            ->when($r->query('employee'), fn ($q, $id) => $q->whereKey($id))
            ->orderBy('branch')->orderBy('name')->get();
        abort_if($list->isEmpty(), 404, 'Generate a QR first.');
        $list->each(fn ($e) => $e->qr = base64_encode((string) QrCode::format('svg')->size(150)->margin(1)->generate($e->ticket->token)));
        return Pdf::loadView('tickets', ['pages' => $list->chunk(9)])->setPaper('letter')->download('tickets.pdf');
    }
    private function ticket(Employee $e): void {
        if ($e->ticket()->exists()) return; // keep printed tickets valid
        do { $pin = (string) random_int(100000, 999999); } while (Ticket::where('pin', $pin)->exists());
        $e->ticket()->create(['token' => (string) Str::uuid(), 'pin' => $pin]);
    }
}
