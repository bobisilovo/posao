<?php

use App\Actions\Absences\ApproveAbsence;
use App\Actions\Absences\RejectAbsence;
use App\Enums\AbsenceStatus;
use App\Enums\AbsenceType;
use App\Filament\Resources\Absences\Pages\ListAbsences;
use App\Models\Absence;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('employee can request annual leave without a certificate', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->get(route('absences.create', AbsenceType::Annual->value))
        ->assertOk()
        ->assertDontSee('name="certificate"', false);

    $this->actingAs($employee)->post(route('absences.store'), [
        'type' => AbsenceType::Annual->value,
        'start_date' => '2027-01-10',
        'end_date' => '2027-01-14',
        'reason' => 'Porodična putovanja',
    ])->assertRedirect(route('absences.index'))
        ->assertSessionHas('status', __('messages.absences.submitted'));

    $absence = Absence::query()->sole();

    expect($absence->user_id)->toBe($employee->id)
        ->and($absence->institution_id)->toBe($institution->id)
        ->and($absence->type)->toBe(AbsenceType::Annual)
        ->and($absence->status)->toBe(AbsenceStatus::Pending)
        ->and($absence->certificate_path)->toBeNull()
        ->and($absence->daysCount())->toBe(5);

    $this->actingAs($employee)
        ->get(route('absences.index'))
        ->assertOk()
        ->assertSee(__('messages.absences.types.annual'))
        ->assertSee('10.01.2027');
});

test('sick leave requires a certificate and stores it privately', function () {
    Storage::fake('local');

    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->post(route('absences.store'), [
            'type' => AbsenceType::Sick->value,
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-03',
        ])
        ->assertSessionHasErrors(['certificate']);

    expect(Absence::query()->count())->toBe(0);

    $file = UploadedFile::fake()->image('bolovanje.jpg')->size(2048);

    $this->actingAs($employee)->post(route('absences.store'), [
        'type' => AbsenceType::Sick->value,
        'start_date' => '2027-02-01',
        'end_date' => '2027-02-03',
        'reason' => 'Prehlada',
        'certificate' => $file,
    ])->assertRedirect(route('absences.index'));

    $absence = Absence::query()->sole();

    expect($absence->type)->toBe(AbsenceType::Sick)
        ->and($absence->certificate_path)->not->toBeNull()
        ->and($absence->certificate_path)->toStartWith("absence-certificates/{$institution->id}/{$employee->id}/");

    Storage::disk('local')->assertExists($absence->certificate_path);

    $this->actingAs($employee)
        ->get(route('absences.certificate', $absence))
        ->assertOk();

    $colleague = User::factory()->employee($institution)->create();

    $this->actingAs($colleague)
        ->get(route('absences.certificate', $absence))
        ->assertForbidden();

    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin)
        ->get(route('absences.certificate', $absence))
        ->assertOk();
});

test('sick leave certificate larger than 10 MB or wrong type is rejected', function () {
    Storage::fake('local');

    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    $tooLarge = UploadedFile::fake()->create('bolovanje.pdf', 10241, 'application/pdf');

    $this->actingAs($employee)
        ->post(route('absences.store'), [
            'type' => AbsenceType::Sick->value,
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-03',
            'certificate' => $tooLarge,
        ])
        ->assertSessionHasErrors(['certificate']);

    $wrongType = UploadedFile::fake()->create('bolovanje.exe', 100, 'application/octet-stream');

    $this->actingAs($employee)
        ->post(route('absences.store'), [
            'type' => AbsenceType::Sick->value,
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-03',
            'certificate' => $wrongType,
        ])
        ->assertSessionHasErrors(['certificate']);

    expect(Absence::query()->count())->toBe(0);
});

test('end date must be on or after start date', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->post(route('absences.store'), [
            'type' => AbsenceType::Annual->value,
            'start_date' => '2027-01-14',
            'end_date' => '2027-01-10',
        ])
        ->assertSessionHasErrors(['end_date']);

    expect(Absence::query()->count())->toBe(0);
});

test('approve and reject absence actions notify the employee and enforce authorization', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employee = User::factory()->employee($institutionA)->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $adminB = User::factory()->admin($institutionB)->create();
    $absence = Absence::factory()->forEmployee($employee)->create();

    expect(fn () => app(ApproveAbsence::class)->handle($absence, $adminB))
        ->toThrow(AuthorizationException::class);

    $approved = app(ApproveAbsence::class)->handle($absence, $adminA, 'Odobreno.');

    expect($approved->status)->toBe(AbsenceStatus::Approved)
        ->and($approved->reviewed_by_id)->toBe($adminA->id)
        ->and($approved->reviewed_at)->not->toBeNull()
        ->and($approved->review_note)->toBe('Odobreno.');

    expect($employee->notifications()->count())->toBe(1);

    expect(fn () => app(ApproveAbsence::class)->handle($approved, $adminA))
        ->toThrow(ValidationException::class);

    $second = Absence::factory()->forEmployee($employee)->create();

    expect(fn () => app(RejectAbsence::class)->handle($second, $adminA, '   '))
        ->toThrow(ValidationException::class);

    $rejected = app(RejectAbsence::class)->handle($second, $adminA, 'Nema dovoljno dana.');

    expect($rejected->status)->toBe(AbsenceStatus::Rejected)
        ->and($rejected->review_note)->toBe('Nema dovoljno dana.')
        ->and($employee->notifications()->count())->toBe(2);

    $this->actingAs($employee)
        ->get(route('notifications.index'))
        ->assertSee(__('messages.notifications.absence.approved_title'))
        ->assertSee(__('messages.notifications.absence.rejected_title'));
});

test('admin can approve and reject absences from the filament table', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();
    $first = Absence::factory()->forEmployee($employee)->create();
    $second = Absence::factory()->forEmployee($employee)->create();

    $this->actingAs($admin);

    Livewire::test(ListAbsences::class)
        ->assertCanSeeTableRecords([$first, $second])
        ->callTableAction('approve', $first, data: ['review_note' => 'U redu.'])
        ->assertHasNoFormErrors()
        ->callTableAction('reject', $second, data: ['review_note' => ''])
        ->assertHasFormErrors(['review_note']);

    expect($first->refresh()->status)->toBe(AbsenceStatus::Approved)
        ->and($second->refresh()->status)->toBe(AbsenceStatus::Pending);

    $this->actingAs($admin);

    Livewire::test(ListAbsences::class)
        ->callTableAction('reject', $second, data: ['review_note' => 'Nije moguće.'])
        ->assertHasNoFormErrors();

    expect($second->refresh()->status)->toBe(AbsenceStatus::Rejected)
        ->and($second->review_note)->toBe('Nije moguće.');
});

test('absence table is scoped to the reviewers institution', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $employeeB = User::factory()->employee($institutionB)->create();
    $adminA = User::factory()->admin($institutionA)->create();

    $absenceA = Absence::factory()->forEmployee($employeeA)->create();
    $absenceB = Absence::factory()->forEmployee($employeeB)->create();

    $this->actingAs($adminA);

    Livewire::test(ListAbsences::class)
        ->assertCanSeeTableRecords([$absenceA])
        ->assertCanNotSeeTableRecords([$absenceB]);

    $this->actingAs($adminA)
        ->get("/admin/absences/{$absenceB->id}")
        ->assertNotFound();
});
