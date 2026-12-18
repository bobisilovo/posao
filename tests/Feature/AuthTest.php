<?php

use App\Enums\UserRole;
use App\Models\User;

test('a visitor can self-register as a regular user', function () {
    $this->post('/register', [
        'first_name' => 'Marko',
        'last_name' => 'Marković',
        'email' => 'MARKO@example.com',
        'phone' => '0601234567',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertRedirect(route('home'));

    $this->assertAuthenticated();

    $user = User::query()->where('email', 'marko@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->first_name)->toBe('Marko')
        ->and($user->role)->toBe(UserRole::User)
        ->and($user->institution_id)->toBeNull();
});

test('registration requires valid and unique data', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->post('/register', [
        'first_name' => '',
        'last_name' => '',
        'email' => 'taken@example.com',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'password']);

    $this->assertGuest();
});

test('regular user is redirected home after login', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});

test('staff user is redirected to the admin dashboard after login', function () {
    $admin = User::factory()->admin()->create();

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('filament.admin.pages.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('login fails with wrong credentials', function () {
    $user = User::factory()->create();

    $this->from('/login')
        ->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('authenticated users can log out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('login and register pages render their forms', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('action="'.route('login.store').'"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false);

    $this->get('/register')
        ->assertOk()
        ->assertSee('action="'.route('register.store').'"', false)
        ->assertSee('name="first_name"', false)
        ->assertSee('name="password_confirmation"', false);
});

test('authenticated users are redirected away from login and register pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/login')->assertRedirect(route('home'));
    $this->actingAs($user)->get('/register')->assertRedirect(route('home'));
});
