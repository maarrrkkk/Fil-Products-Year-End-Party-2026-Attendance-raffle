<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

test('employee form saves department and position', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/employees', [
            'employee_no' => '0401',
            'department' => 'Admin',
            'name' => 'Calacat Jenalyn G',
            'position' => 'Utility',
            'branch' => 'Calbayog',
        ])
        ->assertRedirect();

    $employee = Employee::where('employee_no', '0401')->firstOrFail();
    expect($employee->department)->toBe('Admin')
        ->and($employee->name)->toBe('Calacat Jenalyn G')
        ->and($employee->position)->toBe('Utility')
        ->and($employee->branch)->toBe('Calbayog');
});

test('employee importer accepts the supplied misspelled header and trims cell whitespace', function () {
    $user = User::factory()->create();
    $csv = "EmoloyeeID, Department, Name, Position, Branch\r\n\t0401 , Admin , Calacat Jenalyn G , Utility , Calbayog \r\n";

    $this->actingAs($user)
        ->post('/employees/import', [
            'csv' => UploadedFile::fake()->createWithContent('employees.csv', $csv),
        ])
        ->assertRedirect()
        ->assertSessionHas('ok', '1 saved, 0 skipped.');

    $employee = Employee::where('employee_no', '0401')->firstOrFail();
    expect($employee->department)->toBe('Admin')
        ->and($employee->name)->toBe('Calacat Jenalyn G')
        ->and($employee->position)->toBe('Utility')
        ->and($employee->branch)->toBe('Calbayog');
});

test('employee importer still accepts the previous employee number csv headers', function () {
    $user = User::factory()->create();
    $csv = "employee_no,name,branch\r\nE-300,Legacy Employee,Main\r\n";

    $this->actingAs($user)
        ->post('/employees/import', [
            'csv' => UploadedFile::fake()->createWithContent('employees.csv', $csv),
        ])
        ->assertRedirect()
        ->assertSessionHas('ok', '1 saved, 0 skipped.');

    $employee = Employee::where('employee_no', 'E-300')->firstOrFail();
    expect($employee->name)->toBe('Legacy Employee')
        ->and($employee->department)->toBeNull()
        ->and($employee->position)->toBeNull();
});
