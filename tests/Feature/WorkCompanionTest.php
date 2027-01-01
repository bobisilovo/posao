<?php

use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;

beforeEach(function () {
    config()->set('services.google_maps.key', null);
});

test('employee search returns active coworkers from the same institution only', function () {
    $institution = Institution::factory()->create();
    $otherInstitution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create([
        'first_name' => 'Ana',
        'last_name' => 'Anić',
    ]);
    $colleague = User::factory()->employee($institution)->create([
        'first_name' => 'Marko',
        'last_name' => 'Marković',
    ]);
    $inactive = User::factory()->employee($institution)->inactive()->create([
        'first_name' => 'Milan',
        'last_name' => 'Milić',
    ]);
    $other = User::factory()->employee($otherInstitution)->create([
        'first_name' => 'Marko',
        'last_name' => 'Drugi',
    ]);
    $admin = User::factory()->admin($institution)->create([
        'first_name' => 'Marko',
        'last_name' => 'Admin',
    ]);

    $this->actingAs($employee)
        ->getJson(route('employees.search', ['q' => 'mark']))
        ->assertOk()
        ->assertJsonCount(1, 'employees')
        ->assertJsonPath('employees.0.id', $colleague->id)
        ->assertJsonPath('employees.0.name', Transliteration::forLocale($colleague->full_name))
        ->assertJsonMissing(['id' => $inactive->id])
        ->assertJsonMissing(['id' => $other->id])
        ->assertJsonMissing(['id' => $admin->id])
        ->assertJsonMissing(['id' => $employee->id]);
});

test('employee search works with an empty query and excludes the current user', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $colleague = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->getJson(route('employees.search'))
        ->assertOk()
        ->assertJsonCount(1, 'employees')
        ->assertJsonPath('employees.0.id', $colleague->id);
});

test('employee search is forbidden for staff accounts', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($admin)
        ->getJson(route('employees.search', ['q' => $employee->first_name]))
        ->assertForbidden();
});

test('arrival stores selected coworkers as relations and legacy summary', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
    ]);
    $employee = User::factory()->employee($institution)->create();
    $first = User::factory()->employee($institution)->create([
        'first_name' => 'Marko',
        'last_name' => 'Marković',
    ]);
    $second = User::factory()->employee($institution)->create([
        'first_name' => 'Jovan',
        'last_name' => 'Jovanović',
    ]);

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '0',
        'arrived_with' => '',
        'companions' => [$first->id, $second->id],
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 10,
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'))
        ->assertSessionHasNoErrors();

    $session = WorkSession::query()->sole();
    $companionIds = $session->companions()->pluck('users.id')->all();

    expect($companionIds)->toEqualCanonicalizing([$first->id, $second->id])
        ->and($session->arrived_alone)->toBeFalse()
        ->and($session->arrived_with)->toContain('Jovan')
        ->and($session->arrived_with)->toContain('Marko')
        ->and($session->arrivedWithSummary())->toContain('Marko')
        ->and($employee->accompaniedWorkSessions()->count())->toBe(0);

    expect($first->accompaniedWorkSessions()->pluck('work_sessions.id')->all())->toBe([$session->id]);

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertSee(Transliteration::forLocale($first->full_name));
});

test('arrival rejects coworkers from another institution or the employee themself', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
    ]);
    $otherInstitution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $other = User::factory()->employee($otherInstitution)->create();

    $this->actingAs($employee)
        ->from(route('home', ['start' => 1]))
        ->post(route('work.store'), [
            'arrived_alone' => '0',
            'companions' => [$other->id],
            'detected_latitude' => 44.8123456,
            'detected_longitude' => 20.4612345,
            'location_accuracy' => 10,
            'location_confirmed' => '1',
        ])
        ->assertRedirect(route('home', ['start' => 1]))
        ->assertSessionHasErrors(['companions']);

    $this->actingAs($employee)
        ->from(route('home', ['start' => 1]))
        ->post(route('work.store'), [
            'arrived_alone' => '0',
            'companions' => [$employee->id],
            'detected_latitude' => 44.8123456,
            'detected_longitude' => 20.4612345,
            'location_accuracy' => 10,
            'location_confirmed' => '1',
        ])
        ->assertSessionHasErrors(['companions']);

    expect(WorkSession::query()->count())->toBe(0);
});
