<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('guests cannot access the profile page', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->patch(route('profile.update'), [])->assertRedirect(route('login'));
});

test('user can view and update their profile', function () {
    $user = User::factory()->create(['phone' => null, 'address' => null]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($user->email);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'first_name' => 'Ana',
            'last_name' => 'Anić',
            'email' => 'ana@example.com',
            'phone' => '061111222',
            'address' => 'Ulica 1, Beograd',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->first_name)->toBe('Ana')
        ->and($user->last_name)->toBe('Anić')
        ->and($user->email)->toBe('ana@example.com')
        ->and($user->phone)->toBe('061111222')
        ->and($user->address)->toBe('Ulica 1, Beograd');
});

test('profile email must stay unique', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => 'taken@example.com',
        ])
        ->assertSessionHasErrors('email');
});

test('changing password requires the current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'current_password' => 'not-my-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('user can change their password with the correct current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('leaving the password fields empty keeps the existing password', function () {
    $user = User::factory()->create();
    $originalHash = $user->password;

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'first_name' => 'Novo',
            'last_name' => $user->last_name,
            'email' => $user->email,
            'password' => '',
            'current_password' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->password)->toBe($originalHash);
});
