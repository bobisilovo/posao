<?php

use App\Enums\WorkActivityStatus;
use App\Filament\Pages\MonthlyAttendance;
use App\Filament\Resources\WorkSessions\Pages\ListWorkSessions;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

function hoursSession(User $employee, array $overrides = []): WorkSession
{
    return WorkSession::factory()->forEmployee($employee)->approved()->create(array_merge([
        'arrived_at' => '2027-01-10 08:00:00',
        'finished_at' => '2027-01-10 17:00:00',
    ], $overrides));
}

function runActivityAt(WorkSession $session, WorkActivityStatus $status, string $time): void
{
    $session->transitionActivity(
        $status,
        CarbonImmutable::parse($time, config('app.timezone')),
    );
}

test('net working time excludes breaks and errands while their totals are tracked', function () {
    $institution = Institution::factory()->create(['max_daily_hours' => 8]);
    $employee = User::factory()->employee($institution)->create();
    $session = hoursSession($employee);

    runActivityAt($session, WorkActivityStatus::OnBreak, '2027-01-10 12:00:00');
    runActivityAt($session, WorkActivityStatus::Working, '2027-01-10 12:30:00');
    runActivityAt($session, WorkActivityStatus::OnErrand, '2027-01-10 13:00:00');
    runActivityAt($session, WorkActivityStatus::Working, '2027-01-10 13:30:00');
    runActivityAt($session, WorkActivityStatus::Finished, '2027-01-10 17:00:00');

    $session->refresh();

    expect($session->elapsedSeconds())->toBe(9 * 3600)
        ->and($session->breakSeconds())->toBe(1800)
        ->and($session->errandSeconds())->toBe(1800)
        ->and($session->workingSeconds())->toBe(8 * 3600)
        ->and($session->recognizedHours())->toBe(8.0)
        ->and($session->isOvertime())->toBeFalse();

    $institution->update(['max_daily_hours' => 7.5]);

    expect($session->refresh()->isOvertime())->toBeTrue();
});

test('employee dashboard shows the live activity timer and break totals', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $session = WorkSession::factory()->forEmployee($employee)->create([
        'arrived_at' => now()->subHour(),
    ]);

    $session->transitionActivity(WorkActivityStatus::OnBreak);

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('data-work-timer', false)
        ->assertSee('data-pause-intervals', false)
        ->assertSee('data-activity-timer', false);
});

test('director can manually recognize hours with a required note and reset the override', function () {
    $institution = Institution::factory()->create(['max_daily_hours' => 8]);
    $director = User::factory()->director($institution)->create();
    $employee = User::factory()->employee($institution)->create();
    $session = hoursSession($employee);

    $this->actingAs($director);

    Livewire::test(ListWorkSessions::class)
        ->callTableAction('adjustHours', $session, data: [
            'recognized_hours' => 9.5,
            'hours_note' => 'Zaboravili da se odjave, priznato 9.5h.',
        ])
        ->assertHasNoFormErrors();

    $session->refresh();

    expect($session->manual_hours)->toBe(9.5)
        ->and($session->manual_hours_note)->toContain('Zaboravili')
        ->and($session->hours_adjusted_by_id)->toBe($director->id)
        ->and($session->hours_adjusted_at)->not->toBeNull()
        ->and($session->recognizedHours())->toBe(9.5)
        ->and($session->isOvertime())->toBeTrue();

    Livewire::test(ListWorkSessions::class)
        ->callTableAction('resetHours', $session)
        ->assertHasNoFormErrors();

    $session->refresh();

    expect($session->manual_hours)->toBeNull()
        ->and($session->manual_hours_note)->toBeNull()
        ->and($session->hours_adjusted_by_id)->toBeNull()
        ->and($session->recognizedHours())->toBe(9.0);
});

test('manual hours require a note', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();
    $employee = User::factory()->employee($institution)->create();
    $session = hoursSession($employee);

    $this->actingAs($admin);

    Livewire::test(ListWorkSessions::class)
        ->callTableAction('adjustHours', $session, data: [
            'recognized_hours' => 10,
            'hours_note' => '',
        ])
        ->assertHasFormErrors(['hours_note']);

    expect($session->refresh()->manual_hours)->toBeNull();
});

test('monthly attendance shows daily hours and flags overtime using the company limit', function () {
    $institution = Institution::factory()->create(['max_daily_hours' => 8]);
    $admin = User::factory()->admin($institution)->create();
    $overtimeEmployee = User::factory()->employee($institution)->create(['first_name' => 'Overtime', 'last_name' => 'Radnik']);
    $regularEmployee = User::factory()->employee($institution)->create(['first_name' => 'Regular', 'last_name' => 'Radnik']);

    // 10 hours net.
    hoursSession($overtimeEmployee, [
        'arrived_at' => '2027-01-15 07:00:00',
        'finished_at' => '2027-01-15 17:00:00',
    ]);

    // 8 hours net.
    hoursSession($regularEmployee, [
        'arrived_at' => '2027-01-16 08:00:00',
        'finished_at' => '2027-01-16 16:00:00',
    ]);

    $this->actingAs($admin);

    $component = Livewire::test(MonthlyAttendance::class, ['month' => '2027-01'])->assertOk();
    $matrix = $component->instance()->getAttendanceMatrix();

    $overtimeRow = collect($matrix['rows'])->firstWhere('first_name', Transliteration::forLocale('Overtime'));
    $regularRow = collect($matrix['rows'])->firstWhere('first_name', Transliteration::forLocale('Regular'));

    expect($overtimeRow['days'][15]['worked'])->toBeTrue()
        ->and($overtimeRow['days'][15]['label'])->toBe('10')
        ->and($overtimeRow['days'][15]['overtime'])->toBeTrue()
        ->and($regularRow['days'][16]['label'])->toBe('8')
        ->and($regularRow['days'][16]['overtime'])->toBeFalse()
        ->and($overtimeRow['total_label'])->toBe('10');

    $component->assertSee('10')
        ->assertSee('data-attendance-table', false);
});

test('manual hours override changes attendance cell hours and overtime flag', function () {
    $institution = Institution::factory()->create(['max_daily_hours' => 8]);
    $admin = User::factory()->admin($institution)->create();
    $employee = User::factory()->employee($institution)->create(['first_name' => 'Manual', 'last_name' => 'Radnik']);

    $session = hoursSession($employee, [
        'arrived_at' => '2027-01-17 07:00:00',
        'finished_at' => '2027-01-17 18:00:00',
        'manual_hours' => 6,
        'manual_hours_note' => 'Priznato 6h.',
        'hours_adjusted_by_id' => $admin->id,
        'hours_adjusted_at' => now(),
    ]);

    $this->actingAs($admin);

    $matrix = Livewire::test(MonthlyAttendance::class, ['month' => '2027-01'])
        ->instance()
        ->getAttendanceMatrix();

    $row = collect($matrix['rows'])->firstWhere('first_name', Transliteration::forLocale('Manual'));

    expect($row['days'][17]['label'])->toBe('6')
        ->and($row['days'][17]['overtime'])->toBeFalse();
});
