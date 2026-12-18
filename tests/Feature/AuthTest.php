<?php

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;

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

test('staff user is redirected home after public login', function () {
    $admin = User::factory()->admin()->create();

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('home'));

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

test('production password policy requires mixed case letters numbers and symbols', function () {
    $originalEnvironment = app()->environment();
    app()['env'] = 'production';

    try {
        $rule = PasswordRule::default();
    } finally {
        app()['env'] = $originalEnvironment;
    }

    $passes = fn (string $password): bool => Validator::make(
        ['password' => $password],
        ['password' => [$rule]],
    )->passes();

    expect($passes('password'))->toBeFalse()
        ->and($passes('password123'))->toBeFalse()
        ->and($passes('Password123'))->toBeFalse()
        ->and($passes('Password123!'))->toBeTrue();
});

test('admin login page uses the same login form and redirects to the admin panel', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create([
        'email' => 'admin@prijava.test',
    ]);

    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('action="'.route('admin.login.store').'"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="remember"', false)
        ->assertSee(route('filament.admin.auth.password-reset.request'), false)
        ->assertSee(__('messages.auth.admin_login_subtitle'));

    $this->post('/admin/login', [
        'email' => 'ADMIN@PRIJAVA.TEST',
        'password' => 'password',
    ])->assertRedirect(route('filament.admin.pages.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('regular users cannot sign in through the admin login', function () {
    $user = User::factory()->create();

    $this->from('/admin/login')
        ->post('/admin/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertRedirect('/admin/login')
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe(__('messages.auth.admin_failed'))
        ->and(auth()->check())->toBeFalse();
});

test('staff without an institution or with a wrong password cannot sign in through the admin login', function () {
    $staff = User::factory()->state([
        'role' => 'admin',
        'institution_id' => null,
    ])->create();

    $this->from('/admin/login')
        ->post('/admin/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])
        ->assertRedirect('/admin/login')
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe(__('messages.auth.admin_failed'));

    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();

    $this->from('/admin/login')
        ->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])
        ->assertRedirect('/admin/login')
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe(__('messages.auth.admin_failed'))
        ->and(auth()->check())->toBeFalse();
});

test('authenticated users are redirected away from login and register pages', function () {
    $user = User::factory()->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($user)->get('/login')->assertRedirect(route('home'));
    $this->actingAs($user)->get('/register')->assertRedirect(route('home'));
    $this->actingAs($user)->get('/admin/login')->assertRedirect(route('home'));
    $this->actingAs($superAdmin)->get('/admin/login')->assertRedirect(route('filament.admin.pages.dashboard'));
});
