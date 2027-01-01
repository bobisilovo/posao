<?php

use App\Actions\WorkSessions\ApproveWorkSession;
use App\Actions\WorkSessions\RejectWorkSession;
use App\Enums\WorkActivityStatus;
use App\Filament\Pages\MonthlyAttendance;
use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\WorkSessionsRelationManager;
use App\Models\Activity;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

test('employee dashboard lists all own arrivals with statuses and rejection reasons', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $colleague = User::factory()->employee($institution)->create();

    $approved = WorkSession::factory()->forEmployee($employee)->approved()->finished()->create([
        'arrived_at' => '2026-12-01 08:15:00',
        'finished_at' => '2026-12-01 16:30:00',
    ]);
    $rejected = WorkSession::factory()->forEmployee($employee)->rejected(
        reason: 'Niste bili na lokaciji firme.',
    )->create([
        'arrived_at' => '2026-12-02 09:00:00',
    ]);
    $other = WorkSession::factory()->forEmployee($colleague)->approved()->create([
        'arrived_at' => '2026-12-03 10:45:00',
    ]);

    $response = $this->actingAs($employee)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('messages.work.history.title'))
        ->assertSee($approved->arrived_at->format('d.m.Y H:i'))
        ->assertSee($rejected->arrived_at->format('d.m.Y H:i'))
        ->assertSee($approved->approval_status->getLabel())
        ->assertSee($rejected->approval_status->getLabel())
        ->assertSee('Niste bili na lokaciji firme.')
        ->assertDontSee($other->arrived_at->format('d.m.Y H:i'))
        ->assertSeeHtml('data-arrival-history');

    expect(substr_count($response->getContent(), 'data-arrival-history-item'))->toBe(2);
});

test('employee detail page shows arrival and absence history for that employee', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $admin = User::factory()->admin($institutionA)->create();
    $employee = User::factory()->employee($institutionA)->create([
        'first_name' => 'Mila',
        'last_name' => 'Milić',
    ]);
    $colleague = User::factory()->employee($institutionA)->create();
    $otherInstitutionEmployee = User::factory()->employee($institutionB)->create();

    $ownSession = WorkSession::factory()->forEmployee($employee)->approved($admin)->create([
        'arrived_at' => '2026-12-04 08:00:00',
        'location_accuracy' => 12.5,
    ]);
    $ownSession->transitionActivity(
        WorkActivityStatus::OnErrand,
        CarbonImmutable::parse('2026-12-04 09:00:00', config('app.timezone')),
    );
    $ownSession->transitionActivity(
        WorkActivityStatus::Working,
        CarbonImmutable::parse('2026-12-04 09:10:00', config('app.timezone')),
    );
    $colleagueSession = WorkSession::factory()->forEmployee($colleague)->create([
        'arrived_at' => '2026-12-05 08:00:00',
    ]);
    $otherSession = WorkSession::factory()->forEmployee($otherInstitutionEmployee)->create([
        'arrived_at' => '2026-12-06 08:00:00',
    ]);

    $this->actingAs($admin)
        ->get("/admin/users/{$employee->id}")
        ->assertOk();

    Livewire::test(WorkSessionsRelationManager::class, [
        'ownerRecord' => $employee,
        'pageClass' => ViewUser::class,
    ])
        ->assertSee(__('admin.users.relations.work_sessions'))
        ->assertSee('± 12.5 m')
        ->assertSee($ownSession->activityNoteLines()[0])
        ->assertCanSeeTableRecords([$ownSession])
        ->assertCanNotSeeTableRecords([$colleagueSession, $otherSession]);
});

test('monthly attendance matrix shows D and N per employee and day for the selected month', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $admin = User::factory()->admin($institutionA)->create();
    $employeeA1 = User::factory()->employee($institutionA)->create([
        'first_name' => 'Ana',
        'last_name' => 'Anić',
    ]);
    $employeeA2 = User::factory()->employee($institutionA)->create([
        'first_name' => 'Boris',
        'last_name' => 'Borić',
    ]);
    $employeeB = User::factory()->employee($institutionB)->create([
        'first_name' => 'Cvetko',
        'last_name' => 'Cvetić',
    ]);

    WorkSession::factory()->forEmployee($employeeA1)->approved($admin)->create([
        'arrived_at' => CarbonImmutable::create(2026, 2, 3, 9, 0),
    ]);
    WorkSession::factory()->forEmployee($employeeA1)->pending()->create([
        'arrived_at' => CarbonImmutable::create(2026, 2, 4, 9, 0),
    ]);
    WorkSession::factory()->forEmployee($employeeA1)->rejected($admin)->create([
        'arrived_at' => CarbonImmutable::create(2026, 2, 5, 9, 0),
    ]);
    WorkSession::factory()->forEmployee($employeeA2)->approved($admin)->create([
        'arrived_at' => CarbonImmutable::create(2026, 2, 28, 9, 0),
    ]);
    WorkSession::factory()->forEmployee($employeeB)->approved()->create([
        'arrived_at' => CarbonImmutable::create(2026, 2, 10, 9, 0),
    ]);

    $this->actingAs($admin);

    $component = Livewire::test(MonthlyAttendance::class, ['month' => '2026-02'])
        ->assertOk()
        ->assertSee(__('admin.attendance.title'))
        ->assertSeeHtml('data-attendance-month="2026-02"')
        ->assertSee(Transliteration::forLocale('Ana'))
        ->assertSee(Transliteration::forLocale('Anić'))
        ->assertSee(Transliteration::forLocale('Boris'))
        ->assertDontSee(Transliteration::forLocale('Cvetko'))
        ->assertDontSee(Transliteration::forLocale('Cvetić'));

    $matrix = $component->instance()->getAttendanceMatrix();

    expect($matrix['days'])->toHaveCount(28)
        ->and($matrix['rows'])->toHaveCount(2);

    $ana = collect($matrix['rows'])->firstWhere('first_name', Transliteration::forLocale('Ana'));
    $boris = collect($matrix['rows'])->firstWhere('first_name', Transliteration::forLocale('Boris'));

    expect($ana['rb'])->toBe(1)
        ->and($ana['days'][3]['worked'])->toBeTrue()
        ->and($ana['days'][3]['label'])->not->toBe('0')
        ->and($ana['days'][4]['worked'])->toBeFalse()
        ->and($ana['days'][4]['label'])->toBe('0')
        ->and($ana['days'][5]['worked'])->toBeFalse()
        ->and($boris['days'][28]['worked'])->toBeTrue()
        ->and($ana['total_label'])->not->toBe('');

    $component
        ->call('previousMonth')
        ->assertSet('month', '2026-01')
        ->assertSeeHtml('data-attendance-month="2026-01"');

    expect($component->instance()->getAttendanceMatrix()['days'])->toHaveCount(31);

    $component
        ->call('nextMonth')
        ->assertSet('month', '2026-02')
        ->call('currentMonth')
        ->assertSet('month', now()->format('Y-m'));
});

test('super admin sees employees from all companies in monthly attendance', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employeeA = User::factory()->employee($institutionA)->create(['first_name' => 'Ana', 'last_name' => 'Anić']);
    $employeeB = User::factory()->employee($institutionB)->create(['first_name' => 'Boris', 'last_name' => 'Borić']);
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin);

    $component = Livewire::test(MonthlyAttendance::class, ['month' => '2026-02']);

    expect(collect($component->instance()->getAttendanceMatrix()['rows'])->pluck('first_name')->all())
        ->toEqualCanonicalizing([
            Transliteration::forLocale('Ana'),
            Transliteration::forLocale('Boris'),
        ]);

    $this->get('/admin/monthly-attendance?month=2026-02')
        ->assertOk()
        ->assertSeeHtml('data-attendance-month="2026-02"')
        ->assertSee(Transliteration::forLocale('Ana'))
        ->assertSee(Transliteration::forLocale('Boris'));
});

test('employees cannot access the monthly attendance page', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->get('/admin/monthly-attendance')
        ->assertForbidden();
});

test('model changes and arrival reviews are recorded as activities for the acting user', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create([
        'first_name' => 'Aca',
        'last_name' => 'Admin',
    ]);
    $director = User::factory()->director($institution)->create([
        'first_name' => 'Dara',
        'last_name' => 'Direktor',
    ]);

    $this->actingAs($admin);

    $employee = User::factory()->employee($institution)->create([
        'first_name' => 'Pera',
        'last_name' => 'Perić',
    ]);

    $createdActivity = Activity::query()
        ->where('event', 'created')
        ->where('subject_type', User::class)
        ->where('subject_id', $employee->id)
        ->sole();

    expect($createdActivity->actor_id)->toBe($admin->id)
        ->and($createdActivity->actor_name)->toBe('Aca Admin')
        ->and($createdActivity->institution_id)->toBe($institution->id)
        ->and($createdActivity->subject_label)->toContain('Pera Perić')
        ->and($createdActivity->changes['first_name']['new'])->toBe('Pera')
        ->and($createdActivity->changes['password']['new'])->toBe('[changed]');

    $employee->update(['first_name' => 'Petar']);

    $updatedActivity = Activity::query()
        ->where('event', 'updated')
        ->where('subject_type', User::class)
        ->where('subject_id', $employee->id)
        ->sole();

    expect($updatedActivity->actor_id)->toBe($admin->id)
        ->and($updatedActivity->changes['first_name']['old'])->toBe('Pera')
        ->and($updatedActivity->changes['first_name']['new'])->toBe('Petar');

    $pendingSession = WorkSession::factory()->forEmployee($employee)->create();
    $approved = app(ApproveWorkSession::class)->handle($pendingSession, $director);

    $approvedActivity = Activity::query()
        ->where('event', 'approved')
        ->where('subject_type', WorkSession::class)
        ->where('subject_id', $approved->id)
        ->sole();

    expect($approvedActivity->actor_id)->toBe($director->id)
        ->and($approvedActivity->actor_name)->toBe('Dara Direktor')
        ->and($approvedActivity->institution_id)->toBe($institution->id);

    $pendingForRejection = WorkSession::factory()->forEmployee($employee)->create();
    app(RejectWorkSession::class)->handle($pendingForRejection, $admin, 'Nije došao na posao.');

    $rejectedActivity = Activity::query()
        ->where('event', 'rejected')
        ->where('subject_type', WorkSession::class)
        ->where('subject_id', $pendingForRejection->id)
        ->sole();

    expect($rejectedActivity->actor_id)->toBe($admin->id)
        ->and($rejectedActivity->changes['rejection_reason']['new'])->toBe('Nije došao na posao.');
});

test('activity log is visible only to super admins and scoped for future company access', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $activityA = Activity::factory()->forInstitution($institutionA)->create();
    $activityB = Activity::factory()->forInstitution($institutionB)->create();

    expect(Activity::query()->visibleTo($adminA)->pluck('id')->all())->toBe([$activityA->id])
        ->and(Activity::query()->visibleTo($superAdmin)->pluck('id')->all())->toEqualCanonicalizing([$activityA->id, $activityB->id]);

    $this->actingAs($adminA)->get('/admin/activities')->assertForbidden();

    $this->actingAs($superAdmin);

    Livewire::test(ListActivities::class)
        ->assertCanSeeTableRecords([$activityA, $activityB])
        ->assertTableColumnVisible('institution.name')
        ->callTableAction('view', $activityA)
        ->assertOk();

    $this->get('/admin/activities')
        ->assertOk()
        ->assertSee(__('admin.activities.plural'));
});

test('activity log column for company is only shown to super admins', function () {
    $institution = Institution::factory()->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $activity = Activity::factory()->forInstitution($institution)->create();

    $this->actingAs($superAdmin);

    Livewire::test(ListActivities::class)
        ->assertCanSeeTableRecords([$activity])
        ->assertTableColumnVisible('institution.name');
});
