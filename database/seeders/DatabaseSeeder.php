<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $superAdmin = config('app.super_admin');

        User::query()->firstOrCreate(
            ['email' => Str::lower(trim((string) $superAdmin['email']))],
            [
                'first_name' => $superAdmin['first_name'],
                'last_name' => $superAdmin['last_name'],
                'password' => $superAdmin['password'],
                'role' => UserRole::SuperAdmin,
                'institution_id' => null,
            ],
        );

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $institution = Institution::query()->firstOrCreate(
            ['name' => 'Glavna firma'],
            [
                'address' => 'Glavna ulica 1',
                'phone' => '0111234567',
                'email' => 'kontakt@posao.test',
            ],
        );

        $accounts = [
            [
                'email' => 'admin@posao.test',
                'first_name' => 'Ana',
                'last_name' => 'Admin',
                'password' => 'password',
                'role' => UserRole::Admin,
                'institution_id' => $institution->id,
            ],
            [
                'email' => 'director@posao.test',
                'first_name' => 'Dara',
                'last_name' => 'Direktor',
                'password' => 'password',
                'role' => UserRole::Director,
                'institution_id' => $institution->id,
            ],
            [
                'email' => 'employee@posao.test',
                'first_name' => 'Emil',
                'last_name' => 'Zaposleni',
                'password' => 'password',
                'role' => UserRole::Employee,
                'institution_id' => $institution->id,
            ],
            [
                'email' => 'marko@posao.test',
                'first_name' => 'Marko',
                'last_name' => 'Marković',
                'password' => 'password',
                'role' => UserRole::Employee,
                'institution_id' => $institution->id,
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                $account,
            );
        }
    }
}
