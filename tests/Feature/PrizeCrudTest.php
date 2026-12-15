<?php

use App\Models\Employee;
use App\Models\Prize;
use App\Models\User;
use App\Models\Winner;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function prizeManagementUser(): User
{
    return User::factory()->create([
        'role' => 'staff',
        'password' => 'CurrentPass123!',
    ]);
}

test('staff can add any positive quantity of raffle numbers starting from an empty list', function () {
    $staff = prizeManagementUser();

    $this->actingAs($staff)
        ->post('/raffle/prizes', ['quantity' => 3])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Added 3 raffle numbers.');

    expect(Prize::orderBy('id')->pluck('id')->all())->toBe([1, 2, 3]);

    $this->post('/raffle/prizes', ['quantity' => 2])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Added 2 raffle numbers.');

    expect(Prize::orderBy('id')->pluck('id')->all())->toBe([1, 2, 3, 4, 5]);
});

test('staff can password-confirm deletion of unclaimed raffle numbers', function () {
    $staff = prizeManagementUser();
    $prize = Prize::create([]);

    $this->actingAs($staff)
        ->delete(route('raffle.prizes.destroy', $prize), ['password' => 'incorrect'])
        ->assertRedirect()
        ->assertSessionHasErrors('password')
        ->assertSessionHas('delete_confirmation');

    expect(Prize::find($prize->id))->not->toBeNull();

    $this->delete(route('raffle.prizes.destroy', $prize), ['password' => 'CurrentPass123!'])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Raffle number deleted.');

    expect(Prize::find($prize->id))->toBeNull();
});

test('a raffle number linked to a winner cannot be deleted', function () {
    $staff = prizeManagementUser();
    $employee = Employee::create([
        'employee_no' => 'E-800',
        'name' => 'Raffle Winner',
        'branch' => 'Main',
    ]);
    $prize = Prize::create([]);
    Winner::create([
        'employee_id' => $employee->id,
        'prize_id' => $prize->id,
        'prize' => '#'.$prize->id,
    ]);

    $this->actingAs($staff)
        ->delete(route('raffle.prizes.destroy', $prize), ['password' => 'CurrentPass123!'])
        ->assertRedirect()
        ->assertSessionHasErrors();

    expect(Prize::find($prize->id))->not->toBeNull();
});

test('raffle page displays only number slots and lets staff add numbers when the list is empty', function () {
    $staff = prizeManagementUser();

    $this->actingAs($staff)
        ->get('/raffle')
        ->assertOk()
        ->assertSee('How many numbers to add?')
        ->assertSee('No raffle numbers yet')
        ->assertSee('Add raffle numbers')
        ->assertDontSee('Prize name')
        ->assertDontSee('Show prize name');

    $this->post('/raffle/prizes', ['quantity' => 1])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Added 1 raffle number.');

    $this->get('/raffle')
        ->assertOk()
        ->assertSee('#1');
});
