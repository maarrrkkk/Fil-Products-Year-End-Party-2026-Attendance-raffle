<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('scanning a valid ticket immediately records attendance without a redirect', function () {
    $scanner = User::factory()->create(['role' => 'staff']);
    $employee = Employee::create([
        'employee_no' => 'E-200',
        'name' => 'QR Attendee',
        'branch' => 'Main',
    ]);
    $ticket = Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'valid-ticket-token',
        'pin' => '200200',
    ]);

    $this->actingAs($scanner)
        ->postJson('/check-in/scan', ['token' => $ticket->token])
        ->assertCreated()
        ->assertJsonPath('employeeName', 'QR Attendee')
        ->assertJsonPath('message', 'QR Attendee is present. Attendance recorded.');

    $attendance = Attendance::firstOrFail();
    expect($attendance->employee_id)->toBe($employee->id)
        ->and($attendance->scanned_by)->toBe($scanner->id)
        ->and($attendance->method)->toBe('scan');
});

test('duplicate ticket scans return an already-present response without duplicating attendance', function () {
    $scanner = User::factory()->create(['role' => 'staff']);
    $employee = Employee::create([
        'employee_no' => 'E-201',
        'name' => 'Already Here',
        'branch' => 'Main',
    ]);
    $ticket = Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'already-present-token',
        'pin' => '200201',
    ]);
    Attendance::create([
        'employee_id' => $employee->id,
        'scanned_by' => $scanner->id,
        'method' => 'scan',
    ]);

    $this->actingAs($scanner)
        ->postJson('/check-in/scan', ['token' => $ticket->token])
        ->assertStatus(409)
        ->assertJsonPath('alreadyPresent', true)
        ->assertJsonPath('employeeName', 'Already Here');

    expect(Attendance::count())->toBe(1);
});

test('a separate employee roster device can fetch attendance changes without reloading', function () {
    $phoneStaff = User::factory()->create(['role' => 'staff']);
    $laptopStaff = User::factory()->create(['role' => 'staff']);
    $employee = Employee::create([
        'employee_no' => 'E-202',
        'name' => 'Live Roster Attendee',
        'branch' => 'Main',
    ]);
    $ticket = Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'live-roster-token',
        'pin' => '200202',
    ]);

    $this->actingAs($phoneStaff)
        ->postJson('/check-in/scan', ['token' => $ticket->token])
        ->assertCreated();

    $this->actingAs($laptopStaff)
        ->getJson('/employees/attendance-state')
        ->assertOk()
        ->assertJsonPath('checkedInCount', 1)
        ->assertJsonPath('presentEmployeeIds.0', $employee->id);

    $this->get('/employees')
        ->assertOk()
        ->assertSee('attendance-live-status')
        ->assertSee('refreshAttendanceState');
});

test('unrecognized QR text does not create an attendance record', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $this->actingAs($staff)
        ->postJson('/check-in/scan', ['token' => 'not-a-ticket'])
        ->assertNotFound()
        ->assertJsonPath('message', 'QR ticket not recognized. Check that the employee ticket is valid.');

    expect(Attendance::count())->toBe(0);
});
