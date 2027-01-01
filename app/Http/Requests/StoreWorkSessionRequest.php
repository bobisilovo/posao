<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class StoreWorkSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && Gate::allows('create', WorkSession::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'arrived_with' => ['nullable', 'string', 'max:255'],
            'arrived_alone' => ['nullable', 'boolean'],
            'companions' => ['nullable', 'array', 'max:50'],
            'companions.*' => ['integer', 'distinct'],
            'detected_latitude' => ['required', 'numeric', 'between:-90,90'],
            'detected_longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'selected_address' => ['nullable', 'string', 'max:255'],
            'location_confirmed' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'detected_latitude.required' => __('messages.work.errors.location_required'),
            'detected_longitude.required' => __('messages.work.errors.location_required'),
            'companions.*.exists' => __('messages.work.errors.invalid_companion'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $arrivedWith = trim((string) $this->input('arrived_with', ''));
                $arrivedAlone = $this->boolean('arrived_alone');
                $companions = $this->companionIds();

                if ($companions === [] && $arrivedWith === '' && ! $arrivedAlone) {
                    $validator->errors()->add(
                        'arrived_with',
                        __('messages.work.errors.with_or_alone'),
                    );
                }

                if ($companions !== [] && ! $this->companionsAreAllowed($companions)) {
                    $validator->errors()->add(
                        'companions',
                        __('messages.work.errors.invalid_companion'),
                    );
                }

                if (! $this->boolean('location_confirmed')) {
                    $validator->errors()->add(
                        'location_confirmed',
                        __('messages.work.errors.location_required'),
                    );
                }
            },
        ];
    }

    /**
     * @return list<int>
     */
    public function companionIds(): array
    {
        $raw = $this->input('companions', []);

        if (! is_array($raw)) {
            return [];
        }

        $ids = [];

        foreach ($raw as $value) {
            if (is_numeric($value)) {
                $ids[] = (int) $value;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<int>  $ids
     */
    private function companionsAreAllowed(array $ids): bool
    {
        $user = $this->user();

        if (! $user instanceof User || ! $user->isEmployee() || $user->institution_id === null) {
            return false;
        }

        $allowed = User::query()
            ->where('institution_id', $user->institution_id)
            ->where('role', UserRole::Employee->value)
            ->where('is_active', true)
            ->whereKeyNot($user->getKey())
            ->whereIn('id', $ids)
            ->count();

        return $allowed === count($ids);
    }
}
