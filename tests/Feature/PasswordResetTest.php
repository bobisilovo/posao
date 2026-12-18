<?php

use App\Filament\Auth\RequestPasswordReset;
use App\Models\Institution;
use App\Models\User;
use App\Notifications\FilamentResetPasswordNotification;
use App\Notifications\ResetPasswordNotification;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

test('login page has a forgot password link and forgot page renders', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee(route('password.request'), false);

    $this->get('/forgot-password')
        ->assertOk()
        ->assertSee('action="'.route('password.email').'"', false)
        ->assertSee('name="email"', false);
});

test('password reset link is sent to an existing user in the current locale', function () {
    Notification::fake();

    $user = User::factory()->create([
        'first_name' => 'Ana',
        'last_name' => 'Petrović',
        'email' => 'ana@prijava.test',
    ]);

    $this->withSession(['locale' => 'sr_Cyrl'])
        ->from('/forgot-password')
        ->post('/forgot-password', ['email' => 'ANA@prijava.test'])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent', [], 'sr_Cyrl'));

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user): bool {
        $mail = $notification->toMail($user);

        $expectedUrl = url(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ], false));

        expect($mail->actionUrl)->toBe($expectedUrl)
            ->and($mail->subject)->toBe(__('messages.password_reset.subject', [], 'sr_Cyrl'))
            ->and($mail->greeting)->toBe('Здраво Ана,')
            ->and($mail->actionText)->toBe(__('messages.password_reset.action', [], 'sr_Cyrl'));

        return true;
    });
});

test('reset email text is translated to latin and english', function () {
    $user = User::factory()->create(['first_name' => 'Ana']);
    $notification = new ResetPasswordNotification('token');

    app()->setLocale('sr_Latn');
    expect($notification->toMail($user)->subject)->toBe('Promena lozinke')
        ->and($notification->toMail($user)->greeting)->toBe('Zdravo Ana,');

    app()->setLocale('en');
    expect($notification->toMail($user)->subject)->toBe('Reset your password')
        ->and($notification->toMail($user)->greeting)->toBe('Hello Ana,');
});

test('reset email uses the recipient saved locale', function () {
    app()->setLocale('sr_Cyrl');

    $user = User::factory()->create([
        'first_name' => 'Ana',
        'locale' => 'en',
    ]);

    $mail = (new ResetPasswordNotification('token'))->toMail($user);

    expect($mail->subject)->toBe('Reset your password')
        ->and($mail->greeting)->toBe('Hello Ana,');
});

test('forgot password returns a generic success message for unknown email addresses', function () {
    Notification::fake();

    $this->from('/forgot-password')
        ->post('/forgot-password', ['email' => 'nobody@prijava.test'])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertNothingSent();
});

test('user can reset password with a valid token', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $token = Password::broker()->createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('name="token"', false)
        ->assertSee($user->email);

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.reset'));

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'new-password',
    ])->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});

test('password reset fails with an invalid token', function () {
    $user = User::factory()->create(['password' => 'old-password']);
    Password::broker()->createToken($user);

    $this->from('/reset-password/invalid-token')
        ->post(route('password.store'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrors('email');

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

test('password reset validates password confirmation and minimum length', function () {
    $user = User::factory()->create(['password' => 'old-password']);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors('password');

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'different-password',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

test('admin login page has the forgot password link', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee(route('filament.admin.auth.password-reset.request'), false)
        ->assertSee('Заборавили сте лозинку?');
});

test('admin panel forgot password sends a synchronous localized email with the admin reset url', function () {
    Notification::fake();

    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create([
        'email' => 'admin@prijava.test',
        'first_name' => 'Ana',
        'locale' => 'en',
    ]);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => 'ADMIN@PRIJAVA.TEST'])
        ->call('request')
        ->assertHasNoFormErrors();

    Notification::assertSentTo($admin, FilamentResetPasswordNotification::class, function (FilamentResetPasswordNotification $notification) use ($admin): bool {
        $mail = $notification->toMail($admin);

        return str_contains($mail->actionUrl, '/admin/password-reset/reset')
            && $mail->subject === __('messages.password_reset.subject', [], 'en')
            && $mail->greeting === 'Hello Ana,';
    });
});

test('reset password page shows the email as read-only', function () {
    $user = User::factory()->create(['email' => 'ana@prijava.test']);
    $token = Password::broker()->createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('value="ana@prijava.test"', false)
        ->assertSee('readonly', false);
});

test('a reset token cannot be used to change another account password', function () {
    $victim = User::factory()->create([
        'email' => 'victim@prijava.test',
        'password' => 'victim-password',
    ]);
    $attacker = User::factory()->create([
        'email' => 'attacker@prijava.test',
        'password' => 'attacker-password',
    ]);

    $token = Password::broker()->createToken($attacker);

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $victim->email,
        'password' => 'hacked-password',
        'password_confirmation' => 'hacked-password',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('victim-password', $victim->fresh()->password))->toBeTrue()
        ->and(Hash::check('attacker-password', $attacker->fresh()->password))->toBeTrue();
});

test('authenticated users cannot open forgot or reset pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/forgot-password')->assertRedirect(route('home'));
    $this->actingAs($user)->get('/reset-password/any-token')->assertRedirect(route('home'));
});
