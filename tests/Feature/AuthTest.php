<?php

use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'first_name' => 'Marko',
        'last_name' => 'Marković',
        'email' => 'MARKO@example.com',
        'phone' => '0601234567',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::query()->where('email', 'marko@example.com')->exists())->toBeFalse();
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

test('login page renders its form', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('action="'.route('login.store').'"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false);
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
        'email' => 'admin@posao.test',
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
        'email' => 'ADMIN@POSAO.TEST',
        'password' => 'password',
    ])->assertRedirect(route('filament.admin.pages.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('an employee can switch to a staff account through the admin login', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($employee);

    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('action="'.route('admin.login.store').'"', false);

    $this->post('/admin/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('filament.admin.pages.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('regular users and employees cannot sign in through the admin login', function () {
    $institution = Institution::factory()->create();

    foreach ([
        User::factory()->create(),
        User::factory()->employee($institution)->create(),
    ] as $user) {
        $this->from('/admin/login')
            ->post('/admin/login', [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        expect(session('errors')->first('email'))->toBe(__('messages.auth.admin_failed'))
            ->and(auth()->check())->toBeFalse();
    }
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

test('inactive users cannot sign in through public or admin login', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->inactive()->create();
    $admin = User::factory()->admin($institution)->inactive()->create();

    $this->from('/login')
        ->post('/login', [
            'email' => $employee->email,
            'password' => 'password',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    expect(auth()->check())->toBeFalse();

    $this->from('/admin/login')
        ->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])
        ->assertRedirect('/admin/login')
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe(__('messages.auth.admin_failed'))
        ->and(auth()->check())->toBeFalse();
});

test('authenticated users are redirected away from login while only panel users skip admin login', function () {
    $user = User::factory()->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($user)->get('/login')->assertRedirect(route('home'));
    $this->actingAs($user)->get('/admin/login')
        ->assertOk()
        ->assertSee('action="'.route('admin.login.store').'"', false);
    $this->actingAs($superAdmin)->get('/admin/login')->assertRedirect(route('filament.admin.pages.dashboard'));
});
