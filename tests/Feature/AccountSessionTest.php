<?php

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;

test('current session stays authenticated after changing own password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();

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

    $this->get(route('profile.edit'))
        ->assertOk();
});

test('sessions are invalidated when the account role changes externally', function () {
    $institution = Institution::factory()->create();
    $user = User::factory()->forInstitution($institution)->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();

    $user->forceFill(['role' => UserRole::Admin])->save();

    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('sessions are invalidated when the account institution changes externally', function () {
    $institution = Institution::factory()->create();
    $otherInstitution = Institution::factory()->create();
    $user = User::factory()->forInstitution($institution)->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();

    $user->forceFill(['institution_id' => $otherInstitution->id])->save();

    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('sessions are invalidated when the password changes externally', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();

    $user->forceFill(['password' => 'new-password'])->save();

    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('forced logout keeps the selected locale', function () {
    $institution = Institution::factory()->create();
    $user = User::factory()->forInstitution($institution)->create();

    $this->actingAs($user)
        ->withSession(['locale' => 'en'])
        ->get(route('profile.edit'))
        ->assertOk();

    $user->forceFill(['institution_id' => Institution::factory()->create()->id])->save();

    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('locale', 'en');

    $this->assertGuest();
});

test('sessions are invalidated when the account is deactivated externally', function () {
    $institution = Institution::factory()->create();

    foreach ([
        [User::factory()->admin($institution)->create(), '/admin', route('filament.admin.auth.login')],
        [User::factory()->employee($institution)->create(), route('profile.edit'), route('login')],
    ] as [$user, $path, $loginUrl]) {
        $this->actingAs($user)
            ->get($path)
            ->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get($path)
            ->assertRedirect($loginUrl);

        $this->assertGuest();
    }
});

test('admin sessions are sent back to the admin login when account access changes', function () {
    $institution = Institution::factory()->create();
    $otherInstitution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();

    $admin->forceFill(['institution_id' => $otherInstitution->id])->save();

    $this->get('/admin')
        ->assertRedirect(route('filament.admin.auth.login'));

    $this->assertGuest();
});
