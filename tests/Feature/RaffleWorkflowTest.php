<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Prize;
use App\Models\User;
use App\Models\Winner;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('staff can select an employee, draw a hidden prize number, and reveal it', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $employee = Employee::create([
        'employee_no' => 'E-100',
        'name' => 'Raffle Employee',
        'branch' => 'Main',
    ]);
    Attendance::create([
        'employee_id' => $employee->id,
        'scanned_by' => $staff->id,
        'method' => 'pin',
    ]);
    $prize = Prize::create(['name' => 'Coffee Maker']);

    $this->actingAs($staff)
        ->post('/raffle/employee')
        ->assertRedirect('/raffle');

    $winner = Winner::where('employee_id', $employee->id)->firstOrFail();
    $this->get('/raffle')
        ->assertOk()
        ->assertSee('Raffle Employee')
        ->assertDontSee('Coffee Maker');

    $this->post('/raffle/prize')
        ->assertRedirect('/raffle');

    $winner->refresh();
    expect($winner->prize_id)->toBe($prize->id)
        ->and($winner->prize)->toBe('Pending');

    $this->get('/raffle')
        ->assertOk()
        ->assertSee('Prize number')
        ->assertSee((string) $prize->id)
        ->assertDontSee('Coffee Maker');

    $this->post('/raffle/reveal')
        ->assertRedirect('/raffle')
        ->assertSessionHas('ok', 'Prize revealed: Coffee Maker. Spin again to select the next employee.');

    expect($winner->fresh()->prize)->toBe('Coffee Maker');
    $this->get('/raffle')
        ->assertOk()
        ->assertSee('All checked-in employees have been selected')
        ->assertDontSee('Spin employee wheel');
});

test('authenticated pages are not cached and logout prevents dashboard access', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/scan')->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('private')
        ->and($response->headers->get('Pragma'))->toBe('no-cache');

    $this->post('/logout')->assertRedirect('/login');
    $this->get('/scan')->assertRedirect('/login');
});

test('raffle explains that an employee must be checked in before the employee draw', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    Employee::create([
        'employee_no' => 'E-101',
        'name' => 'Not Checked In',
        'branch' => 'Main',
    ]);
    Prize::create(['name' => 'Coffee Maker']);

    $this->actingAs($staff)
        ->get('/raffle')
        ->assertOk()
        ->assertSee('No employees are checked in yet')
        ->assertDontSee('Spin employee wheel');

    $this->post('/raffle/employee')
        ->assertRedirect('/raffle')
        ->assertSessionHasErrors();

    expect(Winner::count())->toBe(0);
});
