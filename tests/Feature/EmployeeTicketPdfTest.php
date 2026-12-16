<?php

use App\Models\Employee;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an employee ticket can be rendered as a printable PDF', function () {
    config(['dompdf.public_path' => dirname(base_path())]);

    $user = User::factory()->create();
    $employee = Employee::create([
        'employee_no' => 'E-200',
        'name' => 'Print Test',
        'branch' => 'Main',
    ]);
    Ticket::create([
        'employee_id' => $employee->id,
        'token' => 'test-ticket-token',
        'pin' => '123456',
    ]);

    $response = $this->actingAs($user)->get('/tickets/pdf?employee='.$employee->id);

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF');
});
