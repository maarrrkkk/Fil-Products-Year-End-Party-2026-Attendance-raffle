<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, Employee, Ticket};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Table\TableStyle;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EmployeeController extends Controller
{
    public function index() {
        return view('employees', ['employees' => Employee::with('ticket', 'attendance', 'winners.prizeRecord')->orderBy('branch')->orderBy('name')->get()]);
    }

    public function export()
    {
        $employees = Employee::with(['ticket', 'attendance.scanner', 'winners.prizeRecord'])
            ->orderBy('branch')
            ->orderBy('name')
            ->get();

        $headers = [
            'Employee ID',
            'Department',
            'Name',
            'Position',
            'Branch',
            'Ticket Status',
            'Attendance Status',
            'Checked In At',
            'Checked In By',
            'Gift Raffle Status',
            'Gift Raffle Number',
            'Gift Win Date/Time',
            'Grand Raffle Status',
            'Grand Raffle Number',
            'Grand Win Date/Time',
        ];

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('FIL Products')
            ->setTitle('Employee Attendance and Raffle Results');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Employee Status');
        $sheet->fromArray($headers, null, 'A1');
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));

        foreach ($employees as $index => $employee) {
            $giftWinner = $employee->winners->firstWhere('raffle_type', 'gift');
            $grandWinner = $employee->winners->firstWhere('raffle_type', 'grand');
            $attendance = $employee->attendance;
            $values = [
                $employee->employee_no,
                $employee->department,
                $employee->name,
                $employee->position,
                $employee->branch,
                $employee->ticket ? 'Issued' : 'Not issued',
                $attendance ? 'Present' : 'Not checked in',
                $attendance?->created_at?->timezone('Asia/Manila')->format('Y-m-d H:i:s'),
                $attendance?->scanner?->name,
                $this->raffleWinnerStatus($giftWinner),
                $giftWinner?->prizeRecord?->number,
                $giftWinner && $giftWinner->prize !== 'Pending'
                    ? $giftWinner->updated_at?->timezone('Asia/Manila')->format('Y-m-d H:i:s')
                    : null,
                $this->raffleWinnerStatus($grandWinner),
                $grandWinner?->prizeRecord?->number,
                $grandWinner && $grandWinner->prize !== 'Pending'
                    ? $grandWinner->updated_at?->timezone('Asia/Manila')->format('Y-m-d H:i:s')
                    : null,
            ];
            $row = $index + 2;

            foreach ($values as $columnIndex => $value) {
                if ($value !== null) {
                    $column = Coordinate::stringFromColumnIndex($columnIndex + 1);
                    $sheet->setCellValueExplicit($column.$row, (string) $value, DataType::TYPE_STRING);
                }
            }
        }

        $lastRow = max(1, $employees->count() + 1);
        $sheet->freezePane('A2');
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A1:{$lastColumn}1")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('4B1717');

        for ($columnIndex = 1; $columnIndex <= count($headers); $columnIndex++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex))->setAutoSize(true);
        }

        if ($employees->isNotEmpty()) {
            $table = new Table("A1:{$lastColumn}{$lastRow}", 'EmployeeRaffleStatus');
            $table->setStyle((new TableStyle())
                ->setTheme(TableStyle::TABLE_STYLE_MEDIUM2)
                ->setShowRowStripes(true));
            $sheet->addTable($table);
        } else {
            $sheet->setAutoFilter("A1:{$lastColumn}1");
        }

        $filename = 'employee-attendance-raffle-'.now()->format('Ymd-His').'.xlsx';
        $temporaryPath = tempnam(storage_path('app'), 'employee-export-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Unable to create the employee export file.');
        }

        $fileReady = false;
        try {
            (new Xlsx($spreadsheet))->save($temporaryPath);
            $fileReady = true;
        } finally {
            if (! $fileReady && is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }

        return response()->download(
            $temporaryPath,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    public function attendanceState()
    {
        $presentEmployeeIds = Attendance::query()->pluck('employee_id')->map(fn ($id) => (int) $id)->values();

        return response()->json([
            'checkedInCount' => $presentEmployeeIds->count(),
            'presentEmployeeIds' => $presentEmployeeIds,
        ]);
    }

    public function store(Request $r) {
        $d = $r->validate([
            'employee_no' => 'required|string|max:50',
            'department' => 'required|string|max:100',
            'name' => 'required|string|max:100',
            'position' => 'required|string|max:100',
            'branch' => 'required|string|max:100',
        ]);
        Employee::updateOrCreate(
            ['employee_no' => $d['employee_no'], 'branch' => $d['branch']],
            ['department' => $d['department'], 'name' => $d['name'], 'position' => $d['position']]
        );
        return back()->with('ok', 'Employee saved.');
    }
    public function update(Request $r, Employee $employee) {
        $d = $r->validate([
            'employee_no' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_no')
                    ->ignore($employee->id)
                    ->where('branch', $r->input('branch')),
            ],
            'department' => 'nullable|string|max:100',
            'name' => 'required|string|max:100',
            'position' => 'nullable|string|max:100',
            'branch' => 'required|string|max:100',
        ]);
        $employee->update($d);

        return back()->with('ok', 'Employee updated.');
    }
    public function destroy(Request $r, Employee $employee) {
        $force = $r->input('force') === '1';
        if (!$this->passwordMatches($r)) {
            return back()
                ->withErrors(['password' => 'The password is incorrect.'])
                ->with('delete_confirmation', [
                    'url' => route('employees.destroy', $employee),
                    'label' => $employee->name,
                    'force' => $force,
                ]);
        }

        $deleted = DB::transaction(function () use ($employee, $force) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $hasLinkedRecords = $employee->ticket()->exists()
                || $employee->attendance()->exists()
                || $employee->winners()->exists();

            if ($hasLinkedRecords && !$force) {
                return false;
            }

            if ($force) {
                $employee->winners()->delete();
                $employee->ticket()->delete();
                $employee->attendance()->delete();
            }

            $employee->delete();

            return true;
        });

        if (!$deleted) {
            return back()->withErrors('This employee cannot be deleted because a QR ticket, check-in, or raffle win is linked.');
        }

        return back()->with('ok', $force
            ? 'Employee and all linked ticket, check-in, and raffle records deleted.'
            : 'Employee deleted.');
    }
    public function import(Request $r) {
        $r->validate(['csv' => 'required|file|mimes:csv,txt|max:2048']);
        $file = fopen($r->file('csv')->getRealPath(), 'r');
        if ($file === false) {
            return back()->withErrors(['csv' => 'The uploaded CSV could not be opened.']);
        }

        try {
            $header = fgetcsv($file);
            if ($header === false) {
                return back()->withErrors(['csv' => 'The uploaded CSV is empty.']);
            }

            $columns = [];
            foreach ($header as $index => $column) {
                $key = strtolower(preg_replace('/[^a-z0-9]/i', '', trim((string) $column, " \t\n\r\0\x0B\xEF\xBB\xBF")));
                $field = match ($key) {
                    'employeeid', 'emoloyeeid', 'employeeno' => 'employee_no',
                    'department' => 'department',
                    'name' => 'name',
                    'position' => 'position',
                    'branch' => 'branch',
                    default => null,
                };
                if ($field !== null) {
                    $columns[$field] = $index;
                }
            }

            foreach (['employee_no', 'name', 'branch'] as $requiredColumn) {
                if (!array_key_exists($requiredColumn, $columns)) {
                    return back()->withErrors(['csv' => 'CSV must include employee ID, name, and branch columns.']);
                }
            }

            $saved = $skipped = 0;
            while (($row = fgetcsv($file)) !== false) {
                $values = [];
                foreach ($columns as $field => $index) {
                    $values[$field] = trim((string) ($row[$index] ?? ''));
                }

                if ($values['employee_no'] === '' || $values['name'] === '' || $values['branch'] === '') {
                    $skipped++;
                    continue;
                }

                $employeeData = ['name' => $values['name']];
                foreach (['department', 'position'] as $optionalField) {
                    if (array_key_exists($optionalField, $columns)) {
                        $employeeData[$optionalField] = ($values[$optionalField] ?? '') !== ''
                            ? $values[$optionalField]
                            : null;
                    }
                }

                Employee::updateOrCreate(
                    ['employee_no' => $values['employee_no'], 'branch' => $values['branch']],
                    $employeeData
                );
                $saved++;
            }
        } finally {
            fclose($file);
        }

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

    private function raffleWinnerStatus(?\App\Models\Winner $winner): string
    {
        if (!$winner) {
            return 'Not drawn';
        }

        return $winner->prize === 'Pending' ? 'Draw in progress' : 'Won';
    }
}
