<?php

use App\Filament\Resources\Institutions\Pages\CreateInstitution;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('regular users and employees cannot access the admin panel', function () {
    $institution = Institution::factory()->create();

    foreach ([
        User::factory()->create(),
        User::factory()->employee($institution)->create(),
    ] as $actor) {
        $this->actingAs($actor)
            ->get('/admin')
            ->assertForbidden();
    }
});

test('staff members with an institution can access the admin dashboard', function () {
    $institution = Institution::factory()->create();

    foreach ([
        User::factory()->admin($institution)->create(),
        User::factory()->director($institution)->create(),
        User::factory()->superAdmin()->create(),
    ] as $actor) {
        $this->actingAs($actor)
            ->get('/admin')
            ->assertOk();
    }
});

test('staff members without an institution cannot access the admin panel', function () {
    $admin = User::factory()->state(['role' => 'admin', 'institution_id' => null])->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertForbidden();
});

test('admins and directors only see users from their own institution in the table', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $directorA = User::factory()->director($institutionA)->create();
    $userA = User::factory()->forInstitution($institutionA)->create(['email' => 'user-a@example.com']);
    $userB = User::factory()->forInstitution($institutionB)->create(['email' => 'user-b@example.com']);
    $superAdmin = User::factory()->superAdmin()->create(['email' => 'super@example.com']);

    foreach ([$adminA, $directorA] as $actor) {
        $this->actingAs($actor)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('user-a@example.com')
            ->assertDontSee('user-b@example.com')
            ->assertDontSee('super@example.com');
    }

    $this->actingAs($superAdmin)
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('user-a@example.com')
        ->assertSee('user-b@example.com')
        ->assertSee('super@example.com');
});

test('admins cannot open or edit users from another institution', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $userB = User::factory()->forInstitution($institutionB)->create();

    $this->actingAs($adminA)->get("/admin/users/{$userB->id}")->assertNotFound();
    $this->actingAs($adminA)->get("/admin/users/{$userB->id}/edit")->assertNotFound();
});

test('directors and employees cannot open the edit page', function () {
    $institution = Institution::factory()->create();
    $target = User::factory()->forInstitution($institution)->create();
    $director = User::factory()->director($institution)->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($director)->get("/admin/users/{$target->id}/edit")->assertForbidden();
    $this->actingAs($employee)->get("/admin/users/{$target->id}/edit")->assertForbidden();
});

test('director can edit employees in their institution but not staff accounts', function () {
    $institution = Institution::factory()->create();
    $director = User::factory()->director($institution)->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($director)
        ->get("/admin/users/{$employee->id}/edit")
        ->assertOk();

    Livewire::test(EditUser::class, ['record' => $employee->getRouteKey()])
        ->fillForm([
            'first_name' => 'Izmenjeni',
            'last_name' => $employee->last_name,
            'email' => $employee->email,
            'password' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($employee->refresh()->first_name)->toBe('Izmenjeni')
        ->and($employee->role->value)->toBe('employee');

    $this->actingAs($director)
        ->get("/admin/users/{$admin->id}/edit")
        ->assertForbidden();
});

test('admin panel topbar shows the language switcher', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('data-language-switcher', false)
        ->assertSee('data-language-flag="rs"', false)
        ->assertSee('data-language-flag="gb"', false)
        ->assertSee('data-language-flag="fr"', false)
        ->assertSee(route('locale.switch', 'sr_Latn'), false)
        ->assertSee(route('locale.switch', 'en'), false)
        ->assertSee(route('locale.switch', 'fr'), false)
        ->assertSee('Français');
});

test('company column is visible only to super admins in the users table', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $director = User::factory()->director($institution)->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($admin);
    Livewire::test(ListUsers::class)
        ->assertTableColumnHidden('institution.name');

    $this->actingAs($director);
    Livewire::test(ListUsers::class)
        ->assertTableColumnHidden('institution.name');

    $this->actingAs($superAdmin);
    Livewire::test(ListUsers::class)
        ->assertTableColumnVisible('institution.name');
});

test('admin create actions and pages use the correct grammar', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->withSession(['locale' => 'sr_Latn'])
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Dodaj korisnika')
        ->assertDontSee('Napravi korisnik');

    $this->actingAs($admin)
        ->withSession(['locale' => 'sr_Latn'])
        ->get('/admin/users/create')
        ->assertOk()
        ->assertSee('Dodaj korisnika')
        ->assertDontSee('Napravi korisnik');

    $this->actingAs($superAdmin)
        ->withSession(['locale' => 'sr_Latn'])
        ->get('/admin/institutions')
        ->assertOk()
        ->assertSee('Dodaj firmu')
        ->assertDontSee('Napravi firmu');

    $this->actingAs($superAdmin)
        ->withSession(['locale' => 'sr_Latn'])
        ->get('/admin/institutions/create')
        ->assertOk()
        ->assertSee('Dodaj firmu')
        ->assertDontSee('Napravi firmu');

    expect(__('admin.users.actions.create', [], 'sr_Cyrl'))->toBe('Додај корисника')
        ->and(__('admin.users.pages.create', [], 'sr_Cyrl'))->toBe('Додај корисника')
        ->and(__('admin.institutions.actions.create', [], 'sr_Cyrl'))->toBe('Додај фирму')
        ->and(__('admin.institutions.pages.create', [], 'sr_Cyrl'))->toBe('Додај фирму');
});

test('database seeder creates demo accounts on the posao.test domain', function () {
    $this->seed();

    expect(User::query()->orderBy('email')->pluck('email')->all())->toBe([
        'admin@posao.test',
        'director@posao.test',
        'employee@posao.test',
        'marko@posao.test',
        'superadmin@posao.test',
    ]);

    expect(User::query()->where('email', 'superadmin@posao.test')->first()->role->value)->toBe('super_admin')
        ->and(User::query()->where('email', 'admin@posao.test')->first()->role->value)->toBe('admin')
        ->and(User::query()->where('email', 'director@posao.test')->first()->role->value)->toBe('director')
        ->and(User::query()->where('email', 'employee@posao.test')->first()->role->value)->toBe('employee')
        ->and(User::query()->where('email', 'marko@posao.test')->first()->role->value)->toBe('employee');
});

test('admin can sign in to the panel with an uppercase email address', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create(['email' => 'admin@posao.test']);

    $this->post('/admin/login', [
        'email' => 'ADMIN@POSAO.TEST',
        'password' => 'password',
    ])->assertRedirect(route('filament.admin.pages.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('staff can access the institutions resource for their own institution', function () {
    $institution = Institution::factory()->create();
    $otherInstitution = Institution::factory()->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $admin = User::factory()->admin($institution)->create();
    $director = User::factory()->director($institution)->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($superAdmin)->get('/admin/institutions')->assertOk();
    $this->actingAs($admin)->get('/admin/institutions')->assertOk();
    $this->actingAs($admin)->get("/admin/institutions/{$institution->id}/edit")->assertOk();
    $this->actingAs($admin)->get("/admin/institutions/{$otherInstitution->id}/edit")->assertNotFound();
    $this->actingAs($director)->get("/admin/institutions/{$institution->id}/edit")->assertOk();
    $this->actingAs($employee)->get('/admin/institutions')->assertForbidden();
});

test('admin can create a user through the filament form in their own institution', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'first_name' => 'Petar',
            'last_name' => 'Petrović',
            'email' => 'PETAR@EXAMPLE.COM',
            'role' => 'director',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('users', [
        'email' => 'petar@example.com',
        'role' => 'director',
        'institution_id' => $institution->id,
    ]);
});

test('admin cannot escalate privileges through tampered form data', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'first_name' => 'Zli',
            'last_name' => 'Admin',
            'email' => 'zli@example.com',
            'role' => 'super_admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->call('create')
        ->assertHasFormErrors();

    $this->assertDatabaseMissing('users', ['email' => 'zli@example.com']);
});

test('director can create an employee tied to their institution', function () {
    $institution = Institution::factory()->create();
    $director = User::factory()->director($institution)->create();

    $this->actingAs($director);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'first_name' => 'Mila',
            'last_name' => 'Milić',
            'email' => 'MILA@EXAMPLE.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('users', [
        'email' => 'mila@example.com',
        'role' => 'employee',
        'institution_id' => $institution->id,
    ]);
});

test('director cannot create a privileged account through tampered form data', function () {
    $institution = Institution::factory()->create();
    $director = User::factory()->director($institution)->create();

    $this->actingAs($director);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'first_name' => 'Zli',
            'last_name' => 'Direktor',
            'email' => 'zli@example.com',
            'role' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->call('create');

    $this->assertDatabaseMissing('users', [
        'email' => 'zli@example.com',
        'role' => 'admin',
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'zli@example.com',
        'role' => 'employee',
        'institution_id' => $institution->id,
    ]);
});

test('admin can edit a user in their institution and change the role', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $target = User::factory()->forInstitution($institution)->create();

    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
        ->fillForm([
            'first_name' => 'Izmenjeno',
            'last_name' => $target->last_name,
            'email' => $target->email,
            'role' => 'employee',
            'password' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $target->refresh();

    expect($target->first_name)->toBe('Izmenjeno')
        ->and($target->role->value)->toBe('employee')
        ->and($target->institution_id)->toBe($institution->id);
});

test('users list tabs separate active and inactive accounts with counts', function () {
    $institution = Institution::factory()->create();
    $otherInstitution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $activeEmployee = User::factory()->employee($institution)->create();
    $inactiveEmployee = User::factory()->employee($institution)->inactive()->create();
    $otherInactiveEmployee = User::factory()->employee($otherInstitution)->inactive()->create();

    $this->actingAs($admin);

    $component = Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$admin, $activeEmployee, $inactiveEmployee])
        ->assertCanNotSeeTableRecords([$otherInactiveEmployee]);

    $tabs = $component->instance()->getTabs();

    expect($tabs['all']->getBadge())->toBe('3')
        ->and($tabs['active']->getBadge())->toBe('2')
        ->and($tabs['inactive']->getBadge())->toBe('1');

    $component
        ->set('activeTab', 'active')
        ->assertCanSeeTableRecords([$admin, $activeEmployee])
        ->assertCanNotSeeTableRecords([$inactiveEmployee])
        ->set('activeTab', 'inactive')
        ->assertCanSeeTableRecords([$inactiveEmployee])
        ->assertCanNotSeeTableRecords([$admin, $activeEmployee]);
});

test('delete is hidden and denied for users with work sessions', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $employeeWithSessions = User::factory()->employee($institution)->create();
    $employeeWithoutSessions = User::factory()->employee($institution)->create();
    WorkSession::factory()->forEmployee($employeeWithSessions)->create();

    expect(Gate::forUser($admin)->allows('delete', $employeeWithSessions))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $employeeWithoutSessions))->toBeTrue();

    $this->actingAs($admin);

    Livewire::test(ListUsers::class)
        ->assertTableActionHidden('delete', $employeeWithSessions)
        ->assertTableActionVisible('delete', $employeeWithoutSessions);

    Livewire::test(EditUser::class, ['record' => $employeeWithSessions->getRouteKey()])
        ->assertActionHidden('delete');

    Livewire::test(EditUser::class, ['record' => $employeeWithoutSessions->getRouteKey()])
        ->assertActionVisible('delete');
});

test('admin can mark a user as no longer employed from the user page', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($admin);

    Livewire::test(ViewUser::class, ['record' => $employee->getRouteKey()])
        ->assertActionVisible('toggleEmploymentStatus')
        ->callAction('toggleEmploymentStatus');

    expect($employee->refresh()->is_active)->toBeFalse()
        ->and($employee->isActive())->toBeFalse();

    Livewire::test(ViewUser::class, ['record' => $employee->getRouteKey()])
        ->callAction('toggleEmploymentStatus');

    expect($employee->refresh()->is_active)->toBeTrue()
        ->and($employee->isActive())->toBeTrue();

    Livewire::test(ViewUser::class, ['record' => $admin->getRouteKey()])
        ->assertActionHidden('toggleEmploymentStatus');
});

test('super admin can create an institution through the filament form', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin);

    Livewire::test(CreateInstitution::class)
        ->fillForm([
            'name' => 'Nova Institucija',
            'address' => 'Bulevar 10',
            'phone' => '011123456',
            'email' => 'KONTAKT@INSTITUCIJA.RS',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('institutions', [
        'name' => 'Nova Institucija',
        'email' => 'kontakt@institucija.rs',
    ]);
});
