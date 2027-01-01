<?php

use App\Actions\WorkSessions\CopyWorkSession;
use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use App\Filament\Resources\WorkSessions\Pages\ListWorkSessions;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use App\Models\WorkSite;
use App\Notifications\WorkSessionReviewedNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('director can copy a work session to selected employees', function () {
    Notification::fake();

    $institution = Institution::factory()->create();
    $director = User::factory()->director($institution)->create();
    $sourceEmployee = User::factory()->employee($institution)->create();
    $first = User::factory()->employee($institution)->create(['first_name' => 'Marko', 'last_name' => 'Marković']);
    $second = User::factory()->employee($institution)->create(['first_name' => 'Jovan', 'last_name' => 'Jovanović']);
    $site = WorkSite::factory()->forInstitution($institution)->create(['name' => 'Site A']);

    $source = WorkSession::factory()->forEmployee($sourceEmployee)->approved($director)->create([
        'work_site_id' => $site->id,
        'work_site_name' => 'Site A',
        'arrived_at' => '2026-12-10 08:00:00',
        'finished_at' => '2026-12-10 16:00:00',
        'activity_status' => WorkActivityStatus::Finished,
        'selected_address' => 'Knez Mihailova 12, Beograd',
        'detected_address' => 'Knez Mihailova 10, Beograd',
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'selected_latitude' => 44.8124,
        'selected_longitude' => 20.4613,
        'workplace_radius_meters' => 15,
        'arrived_with' => 'Neko',
        'arrived_alone' => false,
    ]);

    $result = app(CopyWorkSession::class)->handle($source, $director, [$first->id, $second->id]);

    expect($result['created'])->toBe(2)
        ->and($result['skipped'])->toBe(0)
        ->and($result['skipped_names'])->toBe([]);

    foreach ([$first, $second] as $employee) {
        $copy = WorkSession::query()
            ->where('user_id', $employee->id)
            ->where('source_work_session_id', $source->id)
            ->sole();

        expect($copy->institution_id)->toBe($institution->id)
            ->and($copy->approval_status)->toBe(WorkSessionStatus::Approved)
            ->and($copy->activity_status)->toBe(WorkActivityStatus::Finished)
            ->and($copy->approved_by_id)->toBe($director->id)
            ->and($copy->copied_by_id)->toBe($director->id)
            ->and($copy->approved_at)->not->toBeNull()
            ->and($copy->work_site_id)->toBe($site->id)
            ->and($copy->work_site_name)->toBe('Site A')
            ->and($copy->arrived_at->format('Y-m-d H:i:s'))->toBe('2026-12-10 08:00:00')
            ->and($copy->finished_at->format('Y-m-d H:i:s'))->toBe('2026-12-10 16:00:00')
            ->and($copy->selected_address)->toBe('Knez Mihailova 12, Beograd')
            ->and($copy->detected_address)->toBe('Knez Mihailova 10, Beograd')
            ->and((float) $copy->selected_latitude)->toBe(44.8124)
            ->and($copy->workplace_radius_meters)->toBe(15)
            ->and($copy->arrived_alone)->toBeTrue()
            ->and($copy->arrived_with)->toBeNull();

        Notification::assertSentTo($employee, WorkSessionReviewedNotification::class);
    }
});

test('copy skips the source employee, active sessions and duplicate copies', function () {
    $institution = Institution::factory()->create();
    $director = User::factory()->director($institution)->create();
    $sourceEmployee = User::factory()->employee($institution)->create();
    $free = User::factory()->employee($institution)->create();
    $active = User::factory()->employee($institution)->create();

    $source = WorkSession::factory()->forEmployee($sourceEmployee)->approved()->create();
    WorkSession::factory()->forEmployee($active)->create();

    $result = app(CopyWorkSession::class)->handle($source, $director, [$sourceEmployee->id, $active->id, $free->id]);

    expect($result['created'])->toBe(1)
        ->and($result['skipped'])->toBe(2)
        ->and($result['skipped_names'])->toHaveCount(2);

    $firstCopy = WorkSession::query()
        ->where('user_id', $free->id)
        ->where('source_work_session_id', $source->id)
        ->sole();

    expect($firstCopy->approval_status)->toBe(WorkSessionStatus::Approved);

    WorkSession::query()->whereKey($firstCopy->id)->update([
        'activity_status' => WorkActivityStatus::Finished->value,
        'finished_at' => now(),
    ]);

    $repeat = app(CopyWorkSession::class)->handle($source, $director, [$free->id]);

    expect($repeat['created'])->toBe(0)
        ->and($repeat['skipped'])->toBe(1)
        ->and(WorkSession::query()->where('source_work_session_id', $source->id)->count())->toBe(1);
});

test('copy respects institution scoping and role permissions', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $adminB = User::factory()->admin($institutionB)->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $employeeB = User::factory()->employee($institutionB)->create();
    $source = WorkSession::factory()->forEmployee($employeeA)->approved()->create();

    expect(Gate::forUser($adminA)->allows('copy', $source))->toBeTrue()
        ->and(Gate::forUser(User::factory()->director($institutionA)->create())->allows('copy', $source))->toBeTrue()
        ->and(Gate::forUser(User::factory()->superAdmin()->create())->allows('copy', $source))->toBeTrue()
        ->and(Gate::forUser($adminB)->allows('copy', $source))->toBeFalse()
        ->and(Gate::forUser($employeeA)->allows('copy', $source))->toBeFalse();

    expect(fn () => app(CopyWorkSession::class)->handle($source, $adminA, [$employeeB->id]))
        ->toThrow(ValidationException::class);

    expect(fn () => app(CopyWorkSession::class)->handle($source, $adminB, [$employeeA->id]))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(CopyWorkSession::class)->handle($source, $employeeA, [$employeeA->id]))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(CopyWorkSession::class)->handle($source, $adminA, []))
        ->toThrow(ValidationException::class);

    expect(WorkSession::query()->whereNotNull('source_work_session_id')->count())->toBe(0);
});

test('super admin can copy a work session across institutions without leaking the site', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $employeeB = User::factory()->employee($institutionB)->create();
    $siteA = WorkSite::factory()->forInstitution($institutionA)->create(['name' => 'Site A']);
    $source = WorkSession::factory()->forEmployee($employeeA)->approved()->create([
        'work_site_id' => $siteA->id,
        'work_site_name' => 'Site A',
    ]);

    $result = app(CopyWorkSession::class)->handle($source, $superAdmin, [$employeeB->id]);

    expect($result['created'])->toBe(1);

    $copy = WorkSession::query()->where('user_id', $employeeB->id)->sole();

    expect($copy->institution_id)->toBe($institutionB->id)
        ->and($copy->work_site_id)->toBeNull()
        ->and($copy->work_site_name)->toBeNull()
        ->and($copy->copied_by_id)->toBe($superAdmin->id)
        ->and($copy->approved_by_id)->toBe($superAdmin->id);
});

test('copy action is available on the work sessions table for reviewers', function () {
    $institution = Institution::factory()->create();
    $director = User::factory()->director($institution)->create();
    $sourceEmployee = User::factory()->employee($institution)->create();
    $target = User::factory()->employee($institution)->create();
    $source = WorkSession::factory()->forEmployee($sourceEmployee)->approved()->create();

    $this->actingAs($director);

    Livewire::test(ListWorkSessions::class)
        ->assertTableActionVisible('copySession', $source)
        ->callTableAction('copySession', $source, data: [
            'employee_ids' => [$target->id],
        ])
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('work_sessions', [
        'user_id' => $target->id,
        'institution_id' => $institution->id,
        'source_work_session_id' => $source->id,
        'copied_by_id' => $director->id,
        'approved_by_id' => $director->id,
        'approval_status' => WorkSessionStatus::Approved->value,
    ]);
});
