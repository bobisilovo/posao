<?php

use App\Actions\WorkSessions\ApproveWorkSession;
use App\Actions\WorkSessions\RejectWorkSession;
use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use App\Filament\Resources\WorkSessions\Pages\ListWorkSessions;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\LocationAdjuster;
use App\Support\Transliteration;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('employee home shows only the arrival button until starting an arrival', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('messages.work.actions.arrived'))
        ->assertDontSee(__('messages.work.start_title'));

    $this->actingAs($employee)
        ->get(route('home', ['start' => 1]))
        ->assertOk()
        ->assertSee(__('messages.work.start_title'))
        ->assertSee('name="arrived_with"', false)
        ->assertSee('name="selected_address"', false)
        ->assertSee('name="location_confirmed"', false)
        ->assertSee('data-work-arrival-form', false)
        ->assertSee('data-check-url', false);
});

test('staff home does not show the employee work dashboard', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('messages.welcome.staff_note'))
        ->assertDontSee(__('messages.work.actions.arrived'));
});

test('employee arrival inside the radius is stored as pending with location metadata', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
    ]);
    $employee = User::factory()->employee($institution)->create();

    $response = $this->actingAs($employee)->post(route('work.store'), [
        'arrived_with' => 'Петар',
        'arrived_alone' => '0',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 12.5,
        'location_confirmed' => '1',
    ]);

    $response->assertRedirect(route('home'))
        ->assertSessionHas('status', __('messages.work.flash.arrived'));

    $session = WorkSession::query()->sole();

    expect($session->user_id)->toBe($employee->id)
        ->and($session->institution_id)->toBe($institution->id)
        ->and($session->approval_status)->toBe(WorkSessionStatus::Pending)
        ->and($session->activity_status)->toBe(WorkActivityStatus::Working)
        ->and($session->arrived_with)->toBe(Transliteration::toLatin('Петар'))
        ->and($session->arrived_alone)->toBeFalse()
        ->and((float) $session->detected_latitude)->toBe(44.8123456)
        ->and((float) $session->detected_longitude)->toBe(20.4612345)
        ->and((float) $session->latitude)->toBe(44.8123456)
        ->and((float) $session->longitude)->toBe(20.4612345)
        ->and($session->location_accuracy)->toBe(12.5)
        ->and((float) $session->distance_meters)->toBe(0.0)
        ->and($session->workplace_radius_meters)->toBe(15)
        ->and($session->location_adjusted)->toBeFalse()
        ->and($session->arrived_at)->not->toBeNull();

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('messages.work.pending_notice'))
        ->assertSee(__('messages.work.arrived_with', [
            'with' => Transliteration::forLocale($session->arrived_with),
        ]))
        ->assertSee(number_format((float) $session->latitude, 7).', '.number_format((float) $session->longitude, 7))
        ->assertSee(__('messages.work.location.accuracy', ['meters' => '12.5']));
});

test('arrival outside the workplace radius is blocked on the server', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
    ]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->from(route('home', ['start' => 1]))
        ->post(route('work.store'), [
            'arrived_alone' => '1',
            'detected_latitude' => 44.82,
            'detected_longitude' => 20.47,
            'location_accuracy' => 5,
            'location_confirmed' => '1',
        ])
        ->assertRedirect(route('home', ['start' => 1]))
        ->assertSessionHasErrors(['location']);

    expect(WorkSession::query()->count())->toBe(0);
});

test('arrival just outside the radius is allowed when gps accuracy tolerance covers it', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
    ]);
    $employee = User::factory()->employee($institution)->create();

    // ~30 m north of the workplace with 20 m accuracy: allowed = 15 + 20 = 35 m.
    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8126156,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 20,
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'))
        ->assertSessionHas('status', __('messages.work.flash.arrived'));

    expect(WorkSession::query()->count())->toBe(1);
});

test('arrival tolerance is capped at 25 meters of gps accuracy', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
    ]);
    $employee = User::factory()->employee($institution)->create();

    // ~55 m north; accuracy 100 m is capped at 25 m, so allowed is 40 m.
    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8128406,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 100,
        'location_confirmed' => '1',
    ])->assertSessionHasErrors(['location']);

    expect(WorkSession::query()->count())->toBe(0);
});

test('employee can arrive alone without entering a companion', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
    ]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 8,
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'));

    $session = WorkSession::query()->sole();

    expect($session->arrived_alone)->toBeTrue()
        ->and($session->arrived_with)->toBeNull()
        ->and($session->location_adjusted)->toBeFalse();
});

test('arrival requires a companion or alone flag and a confirmed location', function () {
    $institution = Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
    ]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->from(route('home', ['start' => 1]))
        ->post(route('work.store'), [
            'arrived_with' => '',
            'arrived_alone' => '0',
            'location_confirmed' => '0',
        ])
        ->assertRedirect(route('home', ['start' => 1]))
        ->assertSessionHasErrors(['arrived_with', 'detected_latitude', 'detected_longitude', 'location_confirmed']);

    expect(WorkSession::query()->count())->toBe(0);
});

test('arrival requires institution workplace location to be configured', function () {
    $institution = Institution::factory()->create([
        'latitude' => null,
        'longitude' => null,
    ]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_confirmed' => '1',
    ])->assertSessionHasErrors(['location']);

    expect(WorkSession::query()->count())->toBe(0);
});

test('non-employees cannot create work sessions', function () {
    $institution = Institution::factory()->create();

    foreach ([
        User::factory()->create(),
        User::factory()->admin($institution)->create(),
        User::factory()->director($institution)->create(),
    ] as $actor) {
        $this->actingAs($actor)->post(route('work.store'), [
            'arrived_alone' => '1',
            'detected_latitude' => 44.8123456,
            'detected_longitude' => 20.4612345,
            'location_confirmed' => '1',
        ])->assertForbidden();
    }

    expect(WorkSession::query()->count())->toBe(0);
});

test('employee cannot start another arrival while an active session exists', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    WorkSession::factory()->forEmployee($employee)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'))
        ->assertSessionHas('error', __('messages.work.errors.already_active'));

    expect(WorkSession::query()->count())->toBe(1);
});

test('employee can toggle break and errand activities and finish the work day', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $session = WorkSession::factory()->forEmployee($employee)->approved()->create();

    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::OnBreak->value])
        ->assertRedirect(route('home'))
        ->assertSessionHas('status', __('messages.work.flash.activity_updated'));

    expect($session->refresh()->activity_status)->toBe(WorkActivityStatus::OnBreak)
        ->and($session->activity_changed_at)->not->toBeNull();

    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::OnErrand->value])
        ->assertRedirect(route('home'));

    expect($session->refresh()->activity_status)->toBe(WorkActivityStatus::OnErrand);

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertSee(__('messages.work.actions.errand_return'))
        ->assertSee(__('messages.work.actions.break_go'));

    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::Finished->value])
        ->assertRedirect(route('home'));

    $session->refresh();

    expect($session->activity_status)->toBe(WorkActivityStatus::Finished)
        ->and($session->finished_at)->not->toBeNull()
        ->and($employee->fresh()->activeWorkSession())->toBeNull();

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertSee(__('messages.work.finished_title'))
        ->assertSee(__('messages.work.actions.arrived'));

    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::OnBreak->value])
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', __('messages.work.errors.session_closed'));

    expect($session->refresh()->activity_status)->toBe(WorkActivityStatus::Finished);
});

test('activity changes record errand and break periods for the day note', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $session = WorkSession::factory()->forEmployee($employee)->approved()->create([
        'arrived_at' => '2026-12-10 08:00:00',
    ]);

    $this->travelTo('2026-12-10 09:00:00');
    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::OnErrand->value])
        ->assertRedirect(route('home'));

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertSee(__('messages.work.day_note.title'))
        ->assertSee(__('admin.work_sessions.day_note.entry', [
            'activity' => WorkActivityStatus::OnErrand->getLabel(),
            'started' => '09:00',
            'ended' => __('admin.work_sessions.day_note.ongoing'),
        ]));

    $this->travelTo('2026-12-10 09:25:00');
    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::Working->value])
        ->assertRedirect(route('home'));

    $this->travelTo('2026-12-10 10:00:00');
    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::OnBreak->value])
        ->assertRedirect(route('home'));

    $this->travelTo('2026-12-10 10:15:00');
    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::Finished->value])
        ->assertRedirect(route('home'));

    $session->refresh();
    $periods = $session->activityPeriods();

    expect($periods)->toHaveCount(2)
        ->and($periods[0]['status'])->toBe(WorkActivityStatus::OnErrand)
        ->and($periods[0]['started_at']->format('H:i'))->toBe('09:00')
        ->and($periods[0]['ended_at']?->format('H:i'))->toBe('09:25')
        ->and($periods[1]['status'])->toBe(WorkActivityStatus::OnBreak)
        ->and($periods[1]['started_at']->format('H:i'))->toBe('10:00')
        ->and($periods[1]['ended_at']?->format('H:i'))->toBe('10:15')
        ->and($session->finished_at?->format('H:i'))->toBe('10:15');

    $lines = $session->activityNoteLines();

    expect($lines)->toBe([
        __('admin.work_sessions.day_note.entry', [
            'activity' => WorkActivityStatus::OnErrand->getLabel(),
            'started' => '09:00',
            'ended' => '09:25',
        ]),
        __('admin.work_sessions.day_note.entry', [
            'activity' => WorkActivityStatus::OnBreak->getLabel(),
            'started' => '10:00',
            'ended' => '10:15',
        ]),
    ]);

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertSee($lines[0])
        ->assertSee($lines[1]);
});

test('employee cannot change activity on someone elses session', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $colleague = User::factory()->employee($institution)->create();
    $session = WorkSession::factory()->forEmployee($colleague)->approved()->create();

    $this->actingAs($employee)
        ->patch(route('work.activity', $session), ['activity' => WorkActivityStatus::OnBreak->value])
        ->assertForbidden();

    expect($session->refresh()->activity_status)->toBe(WorkActivityStatus::Working);
});

test('rejected arrival shows its reason and allows a new arrival', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $rejected = WorkSession::factory()
        ->forEmployee($employee)
        ->rejected(reason: 'Локација није одговарала фирми.')
        ->create();

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('messages.work.rejected_title'))
        ->assertSee('Локација није одговарала фирми.')
        ->assertSee(__('messages.work.actions.arrived'));

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'));

    expect(WorkSession::query()->count())->toBe(2)
        ->and($rejected->refresh()->isRejected())->toBeTrue();
});

test('work session policy enforces employee ownership and staff institution access', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employee = User::factory()->employee($institutionA)->create();
    $colleague = User::factory()->employee($institutionA)->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $directorA = User::factory()->director($institutionA)->create();
    $adminB = User::factory()->admin($institutionB)->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $legacyUser = User::factory()->create();

    $session = WorkSession::factory()->forEmployee($employee)->create();

    expect(Gate::forUser($employee)->allows('create', WorkSession::class))->toBeTrue()
        ->and(Gate::forUser($employee)->allows('viewAny', WorkSession::class))->toBeFalse()
        ->and(Gate::forUser($employee)->allows('update', $session))->toBeTrue()
        ->and(Gate::forUser($colleague)->allows('update', $session))->toBeFalse()
        ->and(Gate::forUser($employee)->allows('approve', $session))->toBeFalse()
        ->and(Gate::forUser($employee)->allows('reject', $session))->toBeFalse()
        ->and(Gate::forUser($legacyUser)->allows('create', WorkSession::class))->toBeFalse()
        ->and(Gate::forUser($legacyUser)->allows('viewAny', WorkSession::class))->toBeFalse()
        ->and(Gate::forUser($adminA)->allows('viewAny', WorkSession::class))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('view', $session))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('approve', $session))->toBeTrue()
        ->and(Gate::forUser($adminA)->allows('reject', $session))->toBeTrue()
        ->and(Gate::forUser($directorA)->allows('approve', $session))->toBeTrue()
        ->and(Gate::forUser($adminB)->allows('view', $session))->toBeFalse()
        ->and(Gate::forUser($adminB)->allows('approve', $session))->toBeFalse()
        ->and(Gate::forUser($adminB)->allows('reject', $session))->toBeFalse()
        ->and(Gate::forUser($superAdmin)->allows('view', $session))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('approve', $session))->toBeTrue();
});

test('work sessions are scoped to the reviewers institution', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $employeeB = User::factory()->employee($institutionB)->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $sessionA = WorkSession::factory()->forEmployee($employeeA)->create();
    $sessionB = WorkSession::factory()->forEmployee($employeeB)->create();

    expect(WorkSession::query()->visibleTo($adminA)->pluck('id')->all())->toBe([$sessionA->id])
        ->and(WorkSession::query()->visibleTo($superAdmin)->pluck('id')->all())->toEqualCanonicalizing([$sessionA->id, $sessionB->id])
        ->and(WorkSession::query()->visibleTo($employeeA)->count())->toBe(0);
});

test('approve action records approval and rejects repeat or unauthorized reviews', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employee = User::factory()->employee($institutionA)->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $adminB = User::factory()->admin($institutionB)->create();
    $session = WorkSession::factory()->forEmployee($employee)->create();

    $approved = app(ApproveWorkSession::class)->handle($session, $adminA);

    expect($approved->approval_status)->toBe(WorkSessionStatus::Approved)
        ->and($approved->approved_by_id)->toBe($adminA->id)
        ->and($approved->approved_at)->not->toBeNull()
        ->and($approved->rejected_by_id)->toBeNull()
        ->and($approved->rejection_reason)->toBeNull();

    expect(fn () => app(ApproveWorkSession::class)->handle($approved, $adminA))
        ->toThrow(ValidationException::class);

    $pending = WorkSession::factory()->forEmployee($employee)->create();

    expect(fn () => app(ApproveWorkSession::class)->handle($pending, $adminB))
        ->toThrow(AuthorizationException::class);
});

test('reject action requires a reason and records rejection metadata', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $director = User::factory()->director($institution)->create();
    $session = WorkSession::factory()->forEmployee($employee)->create();

    expect(fn () => app(RejectWorkSession::class)->handle($session, $director, '   '))
        ->toThrow(ValidationException::class);

    expect($session->refresh()->isPending())->toBeTrue();

    $rejected = app(RejectWorkSession::class)->handle($session, $director, '  Niste na lokaciji firme.  ');

    expect($rejected->approval_status)->toBe(WorkSessionStatus::Rejected)
        ->and($rejected->rejected_by_id)->toBe($director->id)
        ->and($rejected->rejected_at)->not->toBeNull()
        ->and($rejected->rejection_reason)->toBe('Niste na lokaciji firme.')
        ->and($rejected->approved_by_id)->toBeNull()
        ->and($rejected->approved_at)->toBeNull();

    expect(fn () => app(RejectWorkSession::class)->handle($rejected, $director, 'Ponovo'))
        ->toThrow(ValidationException::class);
});

test('admin panel work sessions are scoped and pending arrivals can be approved', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $employeeB = User::factory()->employee($institutionB)->create();
    $adminA = User::factory()->admin($institutionA)->create();

    $pendingA = WorkSession::factory()->forEmployee($employeeA)->create();
    $sessionB = WorkSession::factory()->forEmployee($employeeB)->create();

    $this->actingAs($adminA);

    Livewire::test(ListWorkSessions::class)
        ->assertCanSeeTableRecords([$pendingA])
        ->assertCanNotSeeTableRecords([$sessionB])
        ->callTableAction('approve', $pendingA)
        ->assertHasNoFormErrors();

    expect($pendingA->refresh()->approval_status)->toBe(WorkSessionStatus::Approved)
        ->and($pendingA->approved_by_id)->toBe($adminA->id);

    $this->actingAs($adminA)
        ->get("/admin/work-sessions/{$sessionB->id}")
        ->assertNotFound();

    $this->actingAs($adminA)
        ->get("/admin/work-sessions/{$pendingA->id}")
        ->assertOk();
});

test('admin panel reject action requires a visible explanation and stores it', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();
    $session = WorkSession::factory()->forEmployee($employee)->create();

    $this->actingAs($admin);

    Livewire::test(ListWorkSessions::class)
        ->callTableAction('reject', $session, data: ['rejection_reason' => ''])
        ->assertHasFormErrors(['rejection_reason']);

    expect($session->refresh()->isPending())->toBeTrue();

    Livewire::test(ListWorkSessions::class)
        ->callTableAction('reject', $session, data: ['rejection_reason' => 'Nije tačna lokacija.'])
        ->assertHasNoFormErrors();

    $session->refresh();

    expect($session->approval_status)->toBe(WorkSessionStatus::Rejected)
        ->and($session->rejected_by_id)->toBe($admin->id)
        ->and($session->rejection_reason)->toBe('Nije tačna lokacija.');
});

test('manual location arrivals show their address in the admin panel', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();
    $session = WorkSession::factory()
        ->forEmployee($employee)
        ->manualLocation('Knez Mihailova', '12A')
        ->create();

    $displayStreet = Transliteration::forLocale('Knez Mihailova');

    $this->actingAs($admin);

    Livewire::test(ListWorkSessions::class)
        ->assertSee(Transliteration::forLocale('Knez Mihailova 12A'));

    $this->get("/admin/work-sessions/{$session->id}")
        ->assertOk()
        ->assertSee($displayStreet)
        ->assertSee('12A')
        ->assertSee(__('admin.work_sessions.manual_location'));
});

test('admin work session details show location imprecision and the day note', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();
    $session = WorkSession::factory()->forEmployee($employee)->create([
        'location_accuracy' => 12.5,
    ]);

    $session->transitionActivity(
        WorkActivityStatus::OnErrand,
        CarbonImmutable::parse('2026-12-10 09:00:00', config('app.timezone')),
    );
    $session->transitionActivity(
        WorkActivityStatus::Working,
        CarbonImmutable::parse('2026-12-10 09:25:00', config('app.timezone')),
    );

    $dayNoteLine = __('admin.work_sessions.day_note.entry', [
        'activity' => WorkActivityStatus::OnErrand->getLabel(),
        'started' => '09:00',
        'ended' => '09:25',
    ]);

    $this->actingAs($admin)
        ->get("/admin/work-sessions/{$session->id}")
        ->assertOk()
        ->assertSee(__('admin.work_sessions.sections.day_note'))
        ->assertSee($dayNoteLine)
        ->assertSee('± 12.5 m');

    $this->actingAs($admin);

    Livewire::test(ListWorkSessions::class)
        ->assertSee('± 12.5 m');
});

test('employees cannot access the work sessions admin resource', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->get('/admin/work-sessions')
        ->assertForbidden();
});

test('work session status cards show scoped counts and filter the table', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $employeeB = User::factory()->employee($institutionB)->create();
    $adminA = User::factory()->admin($institutionA)->create();

    $pendingA = WorkSession::factory()->forEmployee($employeeA)->pending()->create();
    $approvedA = WorkSession::factory()->forEmployee($employeeA)->approved($adminA)->create();
    $rejectedA = WorkSession::factory()->forEmployee($employeeA)->rejected($adminA)->create();
    $pendingB = WorkSession::factory()->forEmployee($employeeB)->pending()->create();

    $this->actingAs($adminA);

    $component = Livewire::test(ListWorkSessions::class)
        ->assertSeeHtml('data-work-status-card="pending"')
        ->assertSeeHtml('data-work-status-card="approved"')
        ->assertSeeHtml('data-work-status-card="rejected"')
        ->assertCanSeeTableRecords([$pendingA, $approvedA, $rejectedA])
        ->assertCanNotSeeTableRecords([$pendingB]);

    $cards = collect($component->instance()->getStatusCards())->keyBy('value');

    expect($cards[null]['count'])->toBe(3)
        ->and($cards[WorkSessionStatus::Pending->value]['count'])->toBe(1)
        ->and($cards[WorkSessionStatus::Approved->value]['count'])->toBe(1)
        ->and($cards[WorkSessionStatus::Rejected->value]['count'])->toBe(1);

    $component
        ->call('selectStatus', WorkSessionStatus::Pending->value)
        ->assertSet('status', WorkSessionStatus::Pending->value)
        ->assertCanSeeTableRecords([$pendingA])
        ->assertCanNotSeeTableRecords([$approvedA, $rejectedA, $pendingB])
        ->call('selectStatus', WorkSessionStatus::Approved->value)
        ->assertCanSeeTableRecords([$approvedA])
        ->assertCanNotSeeTableRecords([$pendingA, $rejectedA])
        ->call('selectStatus', WorkSessionStatus::Rejected->value)
        ->assertCanSeeTableRecords([$rejectedA])
        ->assertCanNotSeeTableRecords([$pendingA, $approvedA])
        ->call('selectStatus', 'all')
        ->assertSet('status', null)
        ->assertCanSeeTableRecords([$pendingA, $approvedA, $rejectedA])
        ->assertCanNotSeeTableRecords([$pendingB]);
});

test('company column is visible only to super admins in the work sessions table', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();
    $director = User::factory()->director($institution)->create();
    $superAdmin = User::factory()->superAdmin()->create();

    WorkSession::factory()->forEmployee($employee)->create();

    $this->actingAs($admin);
    Livewire::test(ListWorkSessions::class)
        ->assertTableColumnHidden('institution.name');

    $this->actingAs($director);
    Livewire::test(ListWorkSessions::class)
        ->assertTableColumnHidden('institution.name');

    $this->actingAs($superAdmin);
    Livewire::test(ListWorkSessions::class)
        ->assertTableColumnVisible('institution.name');
});

test('location adjuster moves latitude per street and longitude per house number', function () {
    $base = LocationAdjuster::adjust(44.8, 20.4, 0, 0);
    $oneStreet = LocationAdjuster::adjust(44.8, 20.4, 1, 0);
    $minusOneNumber = LocationAdjuster::adjust(44.8, 20.4, 0, -1);

    expect($base['latitude'])->toBe(44.8)
        ->and($base['longitude'])->toBe(20.4)
        ->and($oneStreet['latitude'] - $base['latitude'])->toBeGreaterThan(0.0007)
        ->and($oneStreet['latitude'] - $base['latitude'])->toBeLessThan(0.00073)
        ->and($oneStreet['longitude'])->toBe($base['longitude'])
        ->and($minusOneNumber['latitude'])->toBe($base['latitude'])
        ->and($minusOneNumber['longitude'])->toBeLessThan($base['longitude']);
});
