<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Prize;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Winner;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

function dualRaffleStaff(): User
{
    return User::factory()->create([
        'role' => 'staff',
        'password' => 'CurrentPass123!',
    ]);
}

function dualRaffleEmployee(string $employeeNo, User $staff): Employee
{
    $employee = Employee::create([
        'employee_no' => $employeeNo,
        'department' => 'Operations',
        'name' => "Employee {$employeeNo}",
        'position' => 'Staff',
        'branch' => 'Main',
    ]);

    Attendance::create([
        'employee_id' => $employee->id,
        'scanned_by' => $staff->id,
        'method' => 'manual',
    ]);

    return $employee;
}

test('raffle split migration recovers from its previous partial schema state', function () {
    Schema::table('winners', function (Blueprint $table) {
        $table->dropUnique(['employee_id', 'raffle_type']);
    });
    Schema::table('winners', function (Blueprint $table) {
        $table->unique('employee_id');
    });

    $migration = require database_path('migrations/2026_12_16_000000_split_gift_and_grand_raffles.php');
    $migration->up();

    expect(Schema::hasIndex('winners', ['employee_id', 'raffle_type'], 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('winners', ['employee_id'], 'unique'))->toBeFalse();
});

test('gift raffle runs first and its winner remains eligible for the grand raffle', function () {
    $staff = dualRaffleStaff();
    $employee = dualRaffleEmployee('G-100', $staff);
    $giftPrize = Prize::create(['raffle_type' => 'gift']);
    $grandPrize = Prize::create(['raffle_type' => 'grand']);

    $this->actingAs($staff)
        ->post('/raffle/employee')
        ->assertRedirect('/raffle');

    $giftWinner = Winner::where('employee_id', $employee->id)->firstOrFail();
    expect($giftWinner->raffle_type)->toBe('gift')
        ->and($giftWinner->prize)->toBe('Pending');

    $this->post('/raffle/prize')->assertRedirect('/raffle');

    $giftWinner->refresh();
    expect($giftWinner->prize_id)->toBe($giftPrize->id)
        ->and($giftWinner->prize)->toBe('#'.$giftPrize->number);

    $this->get('/raffle')
        ->assertOk()
        ->assertSee('Grand raffle')
        ->assertSee('The Gift raffle is complete. The Grand raffle is now open.');

    $this->getJson('/raffle/preview/state')
        ->assertJsonPath('raffleType', 'gift')
        ->assertJsonPath('raffleLabel', 'Gift raffle')
        ->assertJsonPath('activeRaffleType', 'grand')
        ->assertJsonPath('activeRaffleLabel', 'Grand raffle');

    $this->post('/raffle/employee')->assertRedirect('/raffle');
    $grandWinner = Winner::where('employee_id', $employee->id)
        ->where('raffle_type', 'grand')
        ->firstOrFail();
    $this->post('/raffle/prize')->assertRedirect('/raffle');

    $grandWinner->refresh();
    expect($grandWinner->prize_id)->toBe($grandPrize->id)
        ->and($employee->fresh()->winners()->count())->toBe(2);
});

test('grand raffle starts when gift numbers are exhausted or no gift-eligible employees remain', function () {
    $staff = dualRaffleStaff();
    $employee = dualRaffleEmployee('G-101', $staff);
    $giftPrize = Prize::create(['raffle_type' => 'gift']);
    Prize::create(['raffle_type' => 'grand']);
    Winner::create([
        'employee_id' => $employee->id,
        'raffle_type' => 'gift',
        'prize_id' => $giftPrize->id,
        'prize' => '#'.$giftPrize->number,
    ]);

    $this->actingAs($staff)
        ->post('/raffle/employee')
        ->assertRedirect('/raffle');

    expect(Winner::where('employee_id', $employee->id)
        ->where('raffle_type', 'grand')
        ->exists())->toBeTrue();
});

test('reset preserves employees and raffle pools by default and requires the account password', function () {
    $staff = dualRaffleStaff();
    $employee = dualRaffleEmployee('R-100', $staff);
    Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'reset-preserve-ticket',
        'pin' => '654321',
    ]);
    Prize::create(['raffle_type' => 'gift']);
    Prize::create(['raffle_type' => 'grand']);
    Winner::create(['employee_id' => $employee->id, 'raffle_type' => 'gift', 'prize' => 'Pending']);

    $this->actingAs($staff)
        ->post('/raffle/reset', ['password' => 'incorrect', 'delete_employees' => '1'])
        ->assertRedirect()
        ->assertSessionHasErrors('password')
        ->assertSessionHas('reset_confirmation.delete_employees', true);

    expect(Employee::count())->toBe(1)
        ->and(Attendance::count())->toBe(1)
        ->and(Winner::count())->toBe(1);

    $this->post('/raffle/reset', ['password' => 'CurrentPass123!'])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Attendance and both raffle results have been reset. Configured raffle number pools were kept.');

    expect(Employee::count())->toBe(1)
        ->and(Ticket::count())->toBe(1)
        ->and(Attendance::count())->toBe(0)
        ->and(Winner::count())->toBe(0)
        ->and(Prize::count())->toBe(2);
});

test('reset can delete employees and both raffle number pools after password confirmation', function () {
    $staff = dualRaffleStaff();
    $employee = dualRaffleEmployee('R-101', $staff);
    Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'reset-delete-ticket',
        'pin' => '654321',
    ]);
    Prize::create(['raffle_type' => 'gift']);
    Prize::create(['raffle_type' => 'grand']);
    Winner::create(['employee_id' => $employee->id, 'raffle_type' => 'gift', 'prize' => 'Pending']);

    $this->actingAs($staff)
        ->post('/raffle/reset', [
            'password' => 'CurrentPass123!',
            'delete_employees' => '1',
            'delete_gift_pool' => '1',
            'delete_grand_pool' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Attendance and both raffle results have been reset. All employees and their linked QR tickets were deleted. The Gift raffle number pool was deleted. The Grand raffle number pool was deleted.');

    expect(Employee::count())->toBe(0)
        ->and(Ticket::count())->toBe(0)
        ->and(Attendance::count())->toBe(0)
        ->and(Winner::count())->toBe(0)
        ->and(Prize::count())->toBe(0);
});

test('employee export is an xlsx workbook with separate gift and grand statuses', function () {
    $staff = dualRaffleStaff();
    $employee = dualRaffleEmployee('=SUM(1,1)', $staff);
    Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'export-ticket',
        'pin' => '654321',
    ]);
    $giftPrize = Prize::create(['raffle_type' => 'gift']);
    $grandPrize = Prize::create(['raffle_type' => 'grand']);
    Winner::create([
        'employee_id' => $employee->id,
        'raffle_type' => 'gift',
        'prize_id' => $giftPrize->id,
        'prize' => '#'.$giftPrize->number,
    ]);
    Winner::create([
        'employee_id' => $employee->id,
        'raffle_type' => 'grand',
        'prize_id' => $grandPrize->id,
        'prize' => '#'.$grandPrize->number,
    ]);

    $response = $this->actingAs($staff)
        ->get('/employees/export')
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertHeader('content-disposition');

    $path = $response->baseResponse->getFile()->getPathname();

    try {
        $workbookBytes = file_get_contents($path);
        expect(substr($workbookBytes, 0, 2))->toBe('PK');

        $archive = new ZipArchive;
        expect($archive->open($path, ZipArchive::CHECKCONS))->toBeTrue();
        $archive->close();

        $sheet = IOFactory::load($path)->getActiveSheet();
        expect($sheet->getCell('A1')->getValue())->toBe('Employee ID')
            ->and($sheet->getCell('J1')->getValue())->toBe('Gift Raffle Status')
            ->and($sheet->getCell('M1')->getValue())->toBe('Grand Raffle Status')
            ->and($sheet->getCell('A2')->getValue())->toBe('=SUM(1,1)')
            ->and($sheet->getCell('A2')->getDataType())->toBe('s')
            ->and($sheet->getCell('J2')->getValue())->toBe('Won')
            ->and($sheet->getCell('K2')->getValue())->toBe('1')
            ->and($sheet->getCell('M2')->getValue())->toBe('Won')
            ->and($sheet->getCell('N2')->getValue())->toBe('1');

        ob_start();
        $response->baseResponse->sendContent();
        $downloadedBytes = ob_get_clean();
        expect($downloadedBytes)->toBe($workbookBytes);
    } finally {
        if (is_file($path)) {
            unlink($path);
        }
    }
});
