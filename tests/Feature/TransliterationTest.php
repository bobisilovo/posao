<?php

use App\Models\Institution;
use App\Models\User;
use App\Support\Transliteration;

test('transliteration converts between cyrillic and latin correctly', function () {
    expect(Transliteration::toCyrillic('Ana Petrović'))->toBe('Ана Петровић')
        ->and(Transliteration::toCyrillic('Ljubica Đorđević'))->toBe('Љубица Ђорђевић')
        ->and(Transliteration::toCyrillic('Njegoš Džip'))->toBe('Његош Џип')
        ->and(Transliteration::toLatin('Ана Петровић'))->toBe('Ana Petrović')
        ->and(Transliteration::toLatin('Љубица Ђорђевић'))->toBe('Ljubica Đorđević')
        ->and(Transliteration::toLatin('ЊЕГОШ ЏИП'))->toBe('NJEGOŠ DŽIP');
});

test('profile values are shown in the selected script while email stays unchanged', function () {
    $institution = Institution::factory()->create(['name' => 'Glavna institucija']);
    $user = User::factory()->forInstitution($institution)->create([
        'first_name' => 'Ana',
        'last_name' => 'Petrović',
        'email' => 'ana.petrovic@prijava.test',
        'address' => 'Glavna ulica 1',
    ]);

    $this->actingAs($user)
        ->withSession(['locale' => 'sr_Cyrl'])
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Ана')
        ->assertSee('Петровић')
        ->assertSee('Главна институција')
        ->assertSee('Главна улица 1')
        ->assertSee('ana.petrovic@prijava.test')
        ->assertDontSee('value="Ana"', false);

    $this->actingAs($user)
        ->withSession(['locale' => 'sr_Latn'])
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Ana')
        ->assertSee('Petrović')
        ->assertSee('Glavna institucija')
        ->assertSee('ana.petrovic@prijava.test');
});

test('admin tables show names and institutions in the selected script', function () {
    $institution = Institution::factory()->create(['name' => 'Glavna institucija']);
    $superAdmin = User::factory()->superAdmin()->create([
        'first_name' => 'Super',
        'last_name' => 'Administrator',
    ]);
    User::factory()->forInstitution($institution)->create([
        'first_name' => 'Ana',
        'last_name' => 'Petrović',
        'email' => 'ana.petrovic@prijava.test',
        'role' => 'admin',
    ]);

    $this->actingAs($superAdmin)
        ->withSession(['locale' => 'sr_Cyrl'])
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Ана')
        ->assertSee('Петровић')
        ->assertSee('Главна институција')
        ->assertSee('ana.petrovic@prijava.test');

    $this->actingAs($superAdmin)
        ->withSession(['locale' => 'en'])
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Ana')
        ->assertSee('Petrović')
        ->assertSee('Glavna institucija')
        ->assertSee('ana.petrovic@prijava.test');
});
