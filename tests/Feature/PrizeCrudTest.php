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

test('staff can add independent gift and grand raffle number sequences', function () {
    $staff = prizeManagementUser();

    $this->actingAs($staff)
        ->post('/raffle/prizes', ['raffle_type' => 'grand', 'quantity' => 3])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Added 3 Grand raffle numbers.');

    expect(Prize::where('raffle_type', 'grand')->orderBy('number')->pluck('number')->all())->toBe([1, 2, 3]);

    $this->post('/raffle/prizes', ['raffle_type' => 'grand', 'quantity' => 2])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Added 2 Grand raffle numbers.');

    $this->post('/raffle/prizes', ['raffle_type' => 'gift', 'quantity' => 2])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Added 2 Gift raffle numbers.');

    expect(Prize::where('raffle_type', 'grand')->orderBy('number')->pluck('number')->all())->toBe([1, 2, 3, 4, 5])
        ->and(Prize::where('raffle_type', 'gift')->orderBy('number')->pluck('number')->all())->toBe([1, 2]);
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
        ->assertSessionHas('ok', 'Grand raffle number deleted.');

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
        ->assertSee('How many grand raffle numbers to add?')
        ->assertSee('No numbers added to this raffle yet.')
        ->assertSee('Add Grand raffle numbers')
        ->assertDontSee('Prize name')
        ->assertDontSee('Show prize name');

    $this->post('/raffle/prizes', ['raffle_type' => 'grand', 'quantity' => 1])
        ->assertRedirect()
        ->assertSessionHas('ok', 'Added 1 Grand raffle number.');

    $this->get('/raffle')
        ->assertOk()
        ->assertSee('#1');
});
