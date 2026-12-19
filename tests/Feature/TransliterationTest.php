<?php

use App\Filament\Resources\Institutions\Pages\ListInstitutions;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Institution;
use App\Models\User;
use App\Support\Transliteration;
use Livewire\Livewire;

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

test('names and institution text are stored canonically while email is normalized', function () {
    $institution = Institution::factory()->create([
        'name' => 'Главна институција',
        'address' => 'Главна улица 1',
        'email' => 'KONTAKT@PRIMER.RS',
    ]);
    $user = User::factory()->create([
        'first_name' => 'Ана',
        'last_name' => 'Петровић',
        'address' => 'Његошева 5',
        'email' => 'ANA@PRIMER.RS',
    ]);

    expect($institution->getRawOriginal('name'))->toBe('Glavna institucija')
        ->and($institution->getRawOriginal('address'))->toBe('Glavna ulica 1')
        ->and($institution->getRawOriginal('email'))->toBe('kontakt@primer.rs')
        ->and($user->getRawOriginal('first_name'))->toBe('Ana')
        ->and($user->getRawOriginal('last_name'))->toBe('Petrović')
        ->and($user->getRawOriginal('address'))->toBe('Njegoševa 5')
        ->and($user->getRawOriginal('email'))->toBe('ana@primer.rs');
});

test('admin tables can be searched with either cyrillic or latin text', function () {
    $institution = Institution::factory()->create(['name' => 'Главна институција']);
    $superAdmin = User::factory()->superAdmin()->create();
    $target = User::factory()->forInstitution($institution)->create([
        'first_name' => 'Ана',
        'last_name' => 'Петровић',
        'email' => 'ana@example.com',
    ]);

    $this->actingAs($superAdmin);

    Livewire::test(ListUsers::class)
        ->searchTable('Ана')
        ->assertCanSeeTableRecords([$target])
        ->searchTable('Petrović')
        ->assertCanSeeTableRecords([$target])
        ->searchTable('Главна')
        ->assertCanSeeTableRecords([$target]);

    Livewire::test(ListInstitutions::class)
        ->searchTable('Главна')
        ->assertCanSeeTableRecords([$institution])
        ->searchTable('Glavna')
        ->assertCanSeeTableRecords([$institution]);
});

test('admin table search ignores case for diacritic letters', function () {
    $institution = Institution::factory()->create(['name' => 'Општина Житорађа']);
    $superAdmin = User::factory()->superAdmin()->create();
    $target = User::factory()->forInstitution($institution)->create([
        'first_name' => 'Ана',
        'last_name' => 'Петровић',
        'email' => 'ana@example.com',
    ]);

    $this->actingAs($superAdmin);

    Livewire::test(ListUsers::class)
        ->searchTable('ПЕТРОВИЋ')
        ->assertCanSeeTableRecords([$target]);

    Livewire::test(ListInstitutions::class)
        ->searchTable('ОПШТИНА ЖИТОРАЂА')
        ->assertCanSeeTableRecords([$institution]);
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
