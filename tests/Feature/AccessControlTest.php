<?php

use App\Actions\Accounts\PrepareUserAccountData;
use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

test('user policy enforces the role matrix', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();

    $superAdmin = User::factory()->superAdmin()->create();
    $admin = User::factory()->admin($institutionA)->create();
    $director = User::factory()->director($institutionA)->create();
    $employee = User::factory()->employee($institutionA)->create();
    $user = User::factory()->create();

    $sameInstitutionUser = User::factory()->forInstitution($institutionA)->create();
    $otherInstitutionUser = User::factory()->forInstitution($institutionB)->create();
    $otherAdmin = User::factory()->admin($institutionB)->create();

    expect(Gate::forUser($superAdmin)->allows('viewAny', User::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('create', User::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('update', $otherAdmin))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('delete', $otherAdmin))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('delete', $superAdmin))->toBeFalse();

    expect(Gate::forUser($admin)->allows('viewAny', User::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', User::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $sameInstitutionUser))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $sameInstitutionUser))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $sameInstitutionUser))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $otherInstitutionUser))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $otherInstitutionUser))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $otherInstitutionUser))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $superAdmin))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $admin))->toBeFalse();

    expect(Gate::forUser($director)->allows('viewAny', User::class))->toBeTrue()
        ->and(Gate::forUser($director)->allows('view', $sameInstitutionUser))->toBeTrue()
        ->and(Gate::forUser($director)->allows('view', $otherInstitutionUser))->toBeFalse()
        ->and(Gate::forUser($director)->allows('create', User::class))->toBeTrue()
        ->and(Gate::forUser($director)->allows('update', $sameInstitutionUser))->toBeFalse()
        ->and(Gate::forUser($director)->allows('delete', $sameInstitutionUser))->toBeFalse();

    expect(Gate::forUser($employee)->allows('viewAny', User::class))->toBeFalse()
        ->and(Gate::forUser($employee)->allows('view', $employee))->toBeTrue()
        ->and(Gate::forUser($employee)->allows('view', $sameInstitutionUser))->toBeFalse()
        ->and(Gate::forUser($employee)->allows('create', User::class))->toBeFalse()
        ->and(Gate::forUser($employee)->allows('update', $sameInstitutionUser))->toBeFalse()
        ->and(Gate::forUser($employee)->allows('delete', $sameInstitutionUser))->toBeFalse();

    expect(Gate::forUser($user)->allows('viewAny', User::class))->toBeFalse()
        ->and(Gate::forUser($user)->allows('create', User::class))->toBeFalse()
        ->and(Gate::forUser($user)->allows('view', $sameInstitutionUser))->toBeFalse()
        ->and(Gate::forUser($user)->allows('delete', $sameInstitutionUser))->toBeFalse();
});

test('institution policy lets staff manage their own institution and blocks deleting institutions with users', function () {
    $institution = Institution::factory()->create();
    $otherInstitution = Institution::factory()->create();
    $emptyInstitution = Institution::factory()->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $admin = User::factory()->admin($institution)->create();
    $director = User::factory()->director($institution)->create();
    $employee = User::factory()->employee($institution)->create();

    expect(Gate::forUser($superAdmin)->allows('viewAny', Institution::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('delete', $institution))->toBeFalse()
        ->and(Gate::forUser($superAdmin)->allows('delete', $emptyInstitution))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('viewAny', Institution::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $institution))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $institution))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $otherInstitution))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $otherInstitution))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', Institution::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $emptyInstitution))->toBeFalse()
        ->and(Gate::forUser($director)->allows('update', $institution))->toBeTrue()
        ->and(Gate::forUser($director)->allows('create', Institution::class))->toBeFalse()
        ->and(Gate::forUser($employee)->allows('viewAny', Institution::class))->toBeFalse();
});

test('visibleTo scope isolates users by institution', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $directorA = User::factory()->director($institutionA)->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $userA = User::factory()->forInstitution($institutionA)->create();
    $userB = User::factory()->forInstitution($institutionB)->create();
    $regularUser = User::factory()->create();

    expect(User::query()->visibleTo($superAdmin)->count())->toBe(7)
        ->and(User::query()->visibleTo($adminA)->pluck('id')->all())->toEqualCanonicalizing([$adminA->id, $directorA->id, $employeeA->id, $userA->id])
        ->and(User::query()->visibleTo($directorA)->pluck('id')->all())->toEqualCanonicalizing([$adminA->id, $directorA->id, $employeeA->id, $userA->id])
        ->and(User::query()->visibleTo($employeeA)->count())->toBe(0)
        ->and(User::query()->visibleTo($regularUser)->count())->toBe(0);
});

test('admin account creation forces own institution and disallows super admin role', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $otherInstitution = Institution::factory()->create();
    $action = app(PrepareUserAccountData::class);

    $data = $action->handle([
        'first_name' => 'Novi',
        'last_name' => 'Korisnik',
        'email' => 'NOVI@Example.com',
        'role' => UserRole::Employee->value,
        'institution_id' => $otherInstitution->id,
        'password' => 'password123',
    ], $admin);

    expect($data['email'])->toBe('novi@example.com')
        ->and($data['institution_id'])->toBe($institution->id)
        ->and($data['role'])->toBe(UserRole::Employee);

    expect(fn () => $action->handle([
        'first_name' => 'X',
        'last_name' => 'Y',
        'email' => 'x@example.com',
        'role' => UserRole::SuperAdmin->value,
    ], $admin))->toThrow(ValidationException::class);
});

test('director account creation only allows employees in own institution', function () {
    $institution = Institution::factory()->create();
    $otherInstitution = Institution::factory()->create();
    $director = User::factory()->director($institution)->create();
    $action = app(PrepareUserAccountData::class);

    $data = $action->handle([
        'first_name' => 'Novi',
        'last_name' => 'Korisnik',
        'email' => 'novi@example.com',
        'institution_id' => $otherInstitution->id,
        'password' => '',
    ], $director);

    expect($data['role'])->toBe(UserRole::Employee)
        ->and($data['institution_id'])->toBe($institution->id)
        ->and(array_key_exists('password', $data))->toBeFalse();

    expect(fn () => $action->handle([
        'first_name' => 'X',
        'last_name' => 'Y',
        'email' => 'x@example.com',
        'role' => UserRole::Admin->value,
    ], $director))->toThrow(ValidationException::class);
});

test('employees cannot create other accounts', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $action = app(PrepareUserAccountData::class);

    expect(fn () => $action->handle([
        'first_name' => 'Novi',
        'last_name' => 'Korisnik',
        'email' => 'novi@example.com',
        'role' => UserRole::Employee->value,
        'institution_id' => $institution->id,
        'password' => '',
    ], $employee))->toThrow(ValidationException::class);
});

test('super admin can create a super admin without institution but needs institution for staff roles', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $institution = Institution::factory()->create();
    $action = app(PrepareUserAccountData::class);

    $secondSuperAdmin = $action->handle([
        'first_name' => 'Drugi',
        'last_name' => 'Admin',
        'email' => 'admin2@example.com',
        'role' => UserRole::SuperAdmin->value,
        'institution_id' => $institution->id,
    ], $superAdmin);

    expect($secondSuperAdmin['role'])->toBe(UserRole::SuperAdmin)
        ->and($secondSuperAdmin['institution_id'])->toBeNull();

    $staff = $action->handle([
        'first_name' => 'Admin',
        'last_name' => 'Institucije',
        'email' => 'admin@example.com',
        'role' => UserRole::Admin->value,
        'institution_id' => $institution->id,
    ], $superAdmin);

    expect($staff['institution_id'])->toBe($institution->id);

    expect(fn () => $action->handle([
        'first_name' => 'Bez',
        'last_name' => 'Institucije',
        'email' => 'bez@example.com',
        'role' => UserRole::Admin->value,
        'institution_id' => null,
    ], $superAdmin))->toThrow(ValidationException::class);
});

test('users cannot change their own role', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();

    expect(fn () => app(PrepareUserAccountData::class)->handle([
        'role' => UserRole::Director->value,
    ], $admin, $admin))->toThrow(ValidationException::class);
});
