<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Prize;
use App\Models\User;
use App\Models\Winner;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('staff can select an employee and complete the draw using a raffle number', function () {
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
    $prize = Prize::create([]);

    $this->actingAs($staff)
        ->post('/raffle/employee')
        ->assertRedirect('/raffle');

    $winner = Winner::where('employee_id', $employee->id)->firstOrFail();
    $this->get('/raffle')
        ->assertOk()
        ->assertSee('Raffle Employee')
        ->assertDontSee('Show prize name');

    $this->post('/raffle/prize')
        ->assertRedirect('/raffle');

    $winner->refresh();
    expect($winner->prize_id)->toBe($prize->id)
        ->and($winner->prize)->toBe('#'.$prize->number);

    $this->get('/raffle')
        ->assertOk()
        ->assertSee('Raffle number')
        ->assertSee('#'.$prize->number)
        ->assertDontSee('Show prize name');

    expect($winner->fresh()->prize)->toBe('#'.$prize->number);
    $this->get('/raffle')
        ->assertOk()
        ->assertSee('All checked-in employees have been selected')
        ->assertDontSee('Spin employee wheel');
});

test('authenticated pages are not cached and logout prevents dashboard access', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get('http://127.0.0.1:8000/scan')
        ->assertOk()
        ->assertSee('action="/logout"', false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('private')
        ->and($response->headers->get('Pragma'))->toBe('no-cache');

    $this->post('/logout')->assertRedirect('/login');
    $this->get('/scan')->assertRedirect('/login');
});

test('shared layout displays a transparent developer credit', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Developed by')
        ->assertSee('John Mark Aguilar')
        ->assertSee('class="footer-event"', false)
        ->assertSee('developer-credit-container', false)
        ->assertSee('href="https://john-mark-aguilar-portfolio.vercel.app/"', false);
});

test('raffle explains that an employee must be checked in before the employee draw', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    Employee::create([
        'employee_no' => 'E-101',
        'name' => 'Not Checked In',
        'branch' => 'Main',
    ]);
    Prize::create([]);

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

test('raffle stage shares the active draw with other staff and displays no draw controls', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $stageViewer = User::factory()->create(['role' => 'staff']);
    $employee = Employee::create([
        'employee_no' => 'E-102',
        'name' => 'Stage Employee',
        'branch' => 'Main',
    ]);
    Attendance::create([
        'employee_id' => $employee->id,
        'scanned_by' => $staff->id,
        'method' => 'pin',
    ]);
    Prize::create([]);

    $this->actingAs($staff)->post('/raffle/employee')->assertRedirect('/raffle');

    $this->actingAs($stageViewer)
        ->getJson('/raffle/preview/state')
        ->assertOk()
        ->assertJsonPath('employeeName', 'Stage Employee')
        ->assertJsonPath('number', null)
        ->assertJsonPath('pending', true);

    $this->get('/raffle/preview')
        ->assertOk()
        ->assertSee('Raffle Stage')
        ->assertSee('Enter fullscreen')
        ->assertSee('John Mark Aguilar')
        ->assertSee('css/raffle-preview.css?v=', false)
        ->assertSee('js/raffle-preview.js?v=', false)
        ->assertDontSee('Spin employee wheel')
        ->assertDontSee('Spin raffle number');

    $this->post('/raffle/prize')->assertRedirect('/raffle');

    $this->getJson('/raffle/preview/state')
        ->assertJsonPath('employeeName', 'Stage Employee')
        ->assertJsonPath('number', Prize::first()->number)
        ->assertJsonPath('pending', false);
});

test('authenticated read-only users can load the raffle stage and its state', function () {
    $viewer = User::factory()->create(['role' => 'viewer']);

    $this->actingAs($viewer)
        ->get('/raffle/preview')
        ->assertOk()
        ->assertSee('Raffle Stage');

    $this->getJson('/raffle/preview/state')->assertOk();

    auth()->logout();
    $this->get('/raffle/preview')->assertRedirect('/login');
    $this->getJson('/raffle/preview/state')->assertUnauthorized();
});
