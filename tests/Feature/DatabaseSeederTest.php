<?php

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

test('seeder creates configured super admin and demo accounts in local environments', function () {
    $this->seed();

    expect(User::query()->count())->toBe(5)
        ->and(Institution::query()->count())->toBe(1)
        ->and(User::query()->where('email', 'superadmin@prijava.test')->value('role'))->toBe(UserRole::SuperAdmin);

    foreach ([
        'admin@prijava.test' => UserRole::Admin,
        'director@prijava.test' => UserRole::Director,
        'employee@prijava.test' => UserRole::Employee,
        'user@prijava.test' => UserRole::User,
    ] as $email => $role) {
        expect(User::query()->where('email', $email)->value('role'))->toBe($role);
    }
});

test('seeder only creates the configured super admin outside local environments', function () {
    config([
        'app.super_admin.email' => 'ROOT@Example.com',
        'app.super_admin.password' => 'production-password',
        'app.super_admin.first_name' => 'Root',
        'app.super_admin.last_name' => 'Admin',
    ]);

    $originalEnvironment = app()->environment();
    app()['env'] = 'production';

    try {
        Artisan::call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ]);
    } finally {
        app()['env'] = $originalEnvironment;
    }

    $user = User::query()->sole();

    expect($user->email)->toBe('root@example.com')
        ->and($user->role)->toBe(UserRole::SuperAdmin)
        ->and($user->institution_id)->toBeNull()
        ->and(Hash::check('production-password', $user->password))->toBeTrue()
        ->and(Institution::query()->count())->toBe(0)
        ->and(User::query()->where('email', 'admin@prijava.test')->exists())->toBeFalse();
});
