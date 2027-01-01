<?php

namespace App\Http\Controllers;

use App\Enums\AbsenceStatus;
use App\Enums\AbsenceType;
use App\Models\Absence;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AbsenceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $absences = $user->absences()
            ->latest('start_date')
            ->latest('id')
            ->get();

        return view('employee.absences.index', [
            'absences' => $absences,
        ]);
    }

    public function create(Request $request, string $type): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $absenceType = AbsenceType::tryFrom($type);
        abort_if($absenceType === null, 404);

        Gate::authorize('create', Absence::class);

        return view('employee.absences.create', [
            'type' => $absenceType,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        Gate::authorize('create', Absence::class);

        $validated = $request->validate([
            'type' => ['required', Rule::enum(AbsenceType::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'certificate' => [
                Rule::requiredIf(fn (): bool => $request->input('type') === AbsenceType::Sick->value),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:10240',
            ],
        ], [
            'certificate.required' => __('messages.absences.errors.certificate_required'),
        ]);

        $type = AbsenceType::from($validated['type']);
        $certificatePath = null;

        if ($type->requiresCertificate() && $request->hasFile('certificate')) {
            $certificatePath = $request->file('certificate')->store(
                'absence-certificates/'.$user->institution_id.'/'.$user->getKey(),
                'local',
            );
        }

        Absence::query()->create([
            'user_id' => $user->getKey(),
            'institution_id' => $user->institution_id,
            'type' => $type,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => filled($validated['reason'] ?? null) ? trim((string) $validated['reason']) : null,
            'certificate_path' => $certificatePath,
            'status' => AbsenceStatus::Pending,
        ]);

        return redirect()
            ->route('absences.index')
            ->with('status', __('messages.absences.submitted'));
    }

    public function certificate(Absence $absence): StreamedResponse
    {
        Gate::authorize('view', $absence);

        abort_unless($absence->hasCertificate(), 404);

        $path = (string) $absence->certificate_path;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path));
    }
}
