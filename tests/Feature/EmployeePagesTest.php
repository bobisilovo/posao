<?php

use App\Actions\WorkSessions\ApproveWorkSession;
use App\Enums\TaskStatus;
use App\Enums\WorkActivityStatus;
use App\Filament\Resources\Institutions\Pages\EditInstitution;
use App\Models\Absence;
use App\Models\Institution;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;
use Livewire\Livewire;

test('employee pages render monthly report with days, breaks and totals', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    $session = WorkSession::factory()->forEmployee($employee)->approved()->create([
        'arrived_at' => '2026-12-10 08:00:00',
        'finished_at' => '2026-12-10 16:00:00',
        'activity_status' => WorkActivityStatus::Finished,
        'activity_changed_at' => '2026-12-10 16:00:00',
    ]);

    $this->actingAs($employee)
        ->get(route('report.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertSee('12/2026')
        ->assertSee('10.12.2026')
        ->assertSee('08:00')
        ->assertSee('16:00')
        ->assertSee('8:00 h');
});

test('employee pages render history, more and pin screens', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    WorkSession::factory()->forEmployee($employee)->create([
        'arrived_at' => now()->startOfWeek()->setTime(8, 0),
    ]);

    $this->actingAs($employee)
        ->get(route('history.index'))
        ->assertOk()
        ->assertSee(__('messages.history.title'));

    $this->actingAs($employee)
        ->get(route('more.index'))
        ->assertOk()
        ->assertSee(__('messages.more.title'))
        ->assertSee(__('messages.more.pin'))
        ->assertSee('Deutsch')
        ->assertSee('Português');

    $this->actingAs($employee)
        ->get(route('more.pin'))
        ->assertOk()
        ->assertSee('data-pin-settings', false);
});

test('employee navigation shows new tabs with counters', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    Task::factory()->forEmployee($employee)->create(['status' => TaskStatus::Open]);
    Absence::factory()->forEmployee($employee)->create();

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('messages.nav.records'))
        ->assertSee(__('messages.nav.tasks'))
        ->assertSee(__('messages.nav.absences'))
        ->assertSee(__('messages.nav.report'))
        ->assertSee(__('messages.nav.more'))
        ->assertSee('data-pin-lock', false)
        ->assertSee('data-pin-protected', false);
});

test('employee notifications page lists notifications and marks them read on open', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();
    $session = WorkSession::factory()->forEmployee($employee)->create();

    app(ApproveWorkSession::class)->handle($session, $admin);

    expect($employee->unreadNotifications()->count())->toBe(1);

    $this->actingAs($employee)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee(__('messages.notifications.work_session.approved_title'));

    expect($employee->unreadNotifications()->count())->toBe(0);

    $this->actingAs($employee)
        ->from(route('home'))
        ->post(route('notifications.read-all'))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHas('status', __('messages.notifications.all_read'));
});

test('staff users cannot access employee-only pages', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();

    foreach (['tasks.index', 'absences.index', 'report.index', 'history.index', 'more.index', 'notifications.index'] as $routeName) {
        $this->actingAs($admin)
            ->get(route($routeName))
            ->assertForbidden();
    }
});

test('institution location fields can be edited by admin and validated', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
        'phone' => '+381 60 123 4567',
    ]);
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin)
        ->get("/admin/institutions/{$institution->id}/edit")
        ->assertOk()
        ->assertSee(Transliteration::forLocale($institution->name))
        ->assertSee('radius_meters', false)
        ->assertSee('latitude', false);

    $this->actingAs($admin);

    Livewire::test(EditInstitution::class, ['record' => $institution->getRouteKey()])
        ->fillForm([
            'radius_meters' => 250,
        ])
        ->call('save')
        ->assertHasFormErrors(['radius_meters']);

    Livewire::test(EditInstitution::class, ['record' => $institution->getRouteKey()])
        ->fillForm([
            'radius_meters' => 20,
            'latitude' => 44.8124,
            'longitude' => 20.4613,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $institution->refresh();

    expect($institution->radius_meters)->toBe(20)
        ->and((float) $institution->latitude)->toBe(44.8124)
        ->and((float) $institution->longitude)->toBe(20.4613);
});
