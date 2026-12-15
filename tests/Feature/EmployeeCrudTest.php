<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Prize;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Winner;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function employeeManagementUser(): User
{
    return User::factory()->create([
        'role' => 'staff',
        'password' => 'CurrentPass123!',
    ]);
}

function employeeManagementRecord(array $attributes = []): Employee
{
    return Employee::create($attributes + [
        'employee_no' => 'E-700',
        'department' => 'Accounting',
        'name' => 'Test Employee',
        'position' => 'Staff',
        'branch' => 'Main',
    ]);
}

test('staff can update an employee and delete an unlinked employee after password confirmation', function () {
    $staff = employeeManagementUser();
    $employee = employeeManagementRecord();

    $this->actingAs($staff)
        ->put(route('employees.update', $employee), [
            'employee_no' => 'E-701',
            'department' => 'Admin',
            'name' => 'Updated Employee',
            'position' => 'Coordinator',
            'branch' => 'North',
        ])
        ->assertRedirect();

    expect($employee->fresh()->name)->toBe('Updated Employee')
        ->and($employee->fresh()->position)->toBe('Coordinator');

    $this->delete(route('employees.destroy', $employee), ['password' => 'CurrentPass123!'])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Employee deleted.');

    expect(Employee::find($employee->id))->toBeNull();
});

test('employee deletion requires the current password and preserves the record after a mismatch', function () {
    $staff = employeeManagementUser();
    $employee = employeeManagementRecord();

    $this->actingAs($staff)
        ->delete(route('employees.destroy', $employee), ['password' => 'incorrect'])
        ->assertRedirect()
        ->assertSessionHasErrors('password')
        ->assertSessionHas('delete_confirmation');

    expect(Employee::find($employee->id))->not->toBeNull();
});

test('employees linked to attendance, tickets, or raffle wins cannot be deleted', function () {
    $staff = employeeManagementUser();
    $employee = employeeManagementRecord();
    Attendance::create([
        'employee_id' => $employee->id,
        'scanned_by' => $staff->id,
        'method' => 'manual',
    ]);
    Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'linked-ticket-token',
        'pin' => '654321',
    ]);
    Winner::create(['employee_id' => $employee->id, 'prize' => 'Pending']);

    $this->actingAs($staff)
        ->delete(route('employees.destroy', $employee), ['password' => 'CurrentPass123!'])
        ->assertRedirect()
        ->assertSessionHasErrors();

    expect(Employee::find($employee->id))->not->toBeNull();

    $this->get('/employees')
        ->assertOk()
        ->assertSee('Present')
        ->assertSee('Draw in progress')
        ->assertSee('QR ticket issued')
        ->assertSee('check-in recorded')
        ->assertSee('raffle draw linked')
        ->assertSee('data-force-delete-url', false);
});

test('employee roster marks completed raffle winners as won', function () {
    $staff = employeeManagementUser();
    $employee = employeeManagementRecord();
    Winner::create(['employee_id' => $employee->id, 'prize' => 'Gift Card']);

    $this->actingAs($staff)
        ->get('/employees')
        ->assertOk()
        ->assertSee('Won');
});

test('double-confirmed force deletion removes all linked employee records and releases the raffle number', function () {
    $staff = employeeManagementUser();
    $employee = employeeManagementRecord();
    $prize = Prize::create([]);
    Attendance::create([
        'employee_id' => $employee->id,
        'scanned_by' => $staff->id,
        'method' => 'manual',
    ]);
    Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'force-delete-ticket-token',
        'pin' => '654321',
    ]);
    Winner::create([
        'employee_id' => $employee->id,
        'prize_id' => $prize->id,
        'prize' => '#'.$prize->id,
    ]);

    $this->actingAs($staff)
        ->from('/employees')
        ->delete(route('employees.destroy', $employee), [
            'password' => 'CurrentPass123!',
            'force' => '1',
        ])
        ->assertRedirect('/employees')
        ->assertSessionHas('ok', 'Employee and all linked ticket, check-in, and raffle records deleted.');

    expect(Employee::find($employee->id))->toBeNull()
        ->and(Attendance::where('employee_id', $employee->id)->exists())->toBeFalse()
        ->and(Ticket::where('employee_id', $employee->id)->exists())->toBeFalse()
        ->and(Winner::where('employee_id', $employee->id)->exists())->toBeFalse()
        ->and(Prize::whereKey($prize->id)->whereDoesntHave('winners')->exists())->toBeTrue();
});

test('force deletion preserves force mode when password authentication fails', function () {
    $staff = employeeManagementUser();
    $employee = employeeManagementRecord();
    Attendance::create([
        'employee_id' => $employee->id,
        'scanned_by' => $staff->id,
        'method' => 'manual',
    ]);

    $this->actingAs($staff)
        ->delete(route('employees.destroy', $employee), [
            'password' => 'incorrect',
            'force' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('password')
        ->assertSessionHas('delete_confirmation.force', true);

    expect(Employee::find($employee->id))->not->toBeNull();
});

test('force deleting a pending raffle employee clears the draw session for the next employee', function () {
    $staff = employeeManagementUser();
    $selectedEmployee = employeeManagementRecord();
    $nextEmployee = employeeManagementRecord([
        'employee_no' => 'E-701',
        'name' => 'Next Employee',
    ]);
    $prize = Prize::create([]);

    foreach ([$selectedEmployee, $nextEmployee] as $employee) {
        Attendance::create([
            'employee_id' => $employee->id,
            'scanned_by' => $staff->id,
            'method' => 'manual',
        ]);
    }

    $this->actingAs($staff)
        ->post('/raffle/employee')
        ->assertRedirect('/raffle');

    $pendingWinner = Winner::where('prize', 'Pending')->firstOrFail();
    $remainingEmployee = $pendingWinner->employee_id === $selectedEmployee->id
        ? $nextEmployee
        : $selectedEmployee;
    $selectedEmployee = Employee::findOrFail($pendingWinner->employee_id);

    $this->from('/employees')
        ->delete(route('employees.destroy', $selectedEmployee), [
            'password' => 'CurrentPass123!',
            'force' => '1',
        ])
        ->assertRedirect('/employees');

    $this->get('/raffle')->assertOk();
    $this->post('/raffle/employee')
        ->assertRedirect('/raffle')
        ->assertSessionHas('ok', 'Employee selected. The employee can now spin for a raffle number.');

    expect(Winner::where('employee_id', $remainingEmployee->id)->exists())->toBeTrue()
        ->and(Prize::find($prize->id))->not->toBeNull();
});
