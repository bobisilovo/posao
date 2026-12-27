<?php

namespace App\Actions\Accounts;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use App\Support\Transliteration;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PrepareUserAccountData
{
    /**
     * Normalize account data submitted from the admin panel.
     *
     * Enforces role assignment and institution rules on the server so that
     * disabled or hidden form fields cannot be bypassed.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function handle(array $data, User $actor, ?User $target = null): array
    {
        $role = $this->resolveRole($data['role'] ?? null, $actor, $target);

        if ($target?->is($actor) && $role !== $target->role) {
            throw ValidationException::withMessages([
                'data.role' => __('admin.users.errors.cannot_change_own_role'),
            ]);
        }

        if (! $role->isAssignableBy($actor)) {
            throw ValidationException::withMessages([
                'data.role' => __('admin.users.errors.role_not_allowed'),
            ]);
        }

        if (array_key_exists('is_active', $data)) {
            $isActive = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);

            if ($target?->is($actor) && ! $isActive) {
                throw ValidationException::withMessages([
                    'data.is_active' => __('admin.users.errors.cannot_deactivate_self'),
                ]);
            }

            $data['is_active'] = $isActive;
        }

        $data['role'] = $role;
        $data['institution_id'] = $this->resolveInstitutionId($role, $data['institution_id'] ?? null, $actor);

        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = Str::lower(trim($data['email']));
        }

        foreach (['first_name', 'last_name', 'address'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = Transliteration::toLatin($data[$field]);
            }
        }

        if (array_key_exists('password', $data) && blank($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }

    private function resolveRole(mixed $submittedRole, User $actor, ?User $target): UserRole
    {
        if ($submittedRole instanceof UserRole) {
            return $submittedRole;
        }

        if (is_string($submittedRole) && $submittedRole !== '') {
            $role = UserRole::tryFrom($submittedRole);

            if ($role === null) {
                throw ValidationException::withMessages([
                    'data.role' => __('admin.users.errors.role_not_allowed'),
                ]);
            }

            return $role;
        }

        if ($target instanceof User) {
            return $target->role;
        }

        if (in_array($actor->role, [UserRole::Admin, UserRole::Director], true)) {
            return UserRole::Employee;
        }

        throw ValidationException::withMessages([
            'data.role' => __('validation.required', ['attribute' => __('admin.users.fields.role')]),
        ]);
    }

    private function resolveInstitutionId(UserRole $role, mixed $submittedInstitutionId, User $actor): ?int
    {
        if ($role === UserRole::SuperAdmin) {
            return null;
        }

        if ($actor->role === UserRole::SuperAdmin) {
            if (blank($submittedInstitutionId)) {
                if ($role->requiresInstitution()) {
                    throw ValidationException::withMessages([
                        'data.institution_id' => __('validation.required', ['attribute' => __('admin.users.fields.institution')]),
                    ]);
                }

                return null;
            }

            $institutionId = filter_var($submittedInstitutionId, FILTER_VALIDATE_INT);

            if ($institutionId === false || ! Institution::query()->whereKey($institutionId)->exists()) {
                throw ValidationException::withMessages([
                    'data.institution_id' => __('admin.users.errors.institution_not_found'),
                ]);
            }

            return $institutionId;
        }

        if (in_array($actor->role, [UserRole::Admin, UserRole::Director], true)) {
            if ($actor->institution_id === null) {
                throw ValidationException::withMessages([
                    'data.institution_id' => __('admin.users.errors.actor_without_institution'),
                ]);
            }

            return $actor->institution_id;
        }

        throw ValidationException::withMessages([
            'data.institution_id' => __('admin.users.errors.role_not_allowed'),
        ]);
    }
}
