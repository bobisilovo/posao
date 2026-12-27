<?php

namespace App\Http\Requests;

use App\Models\WorkSession;
use App\Support\LocationAdjuster;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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

    protected function prepareForValidation(): void
    {
        if (! $this->filled('location_mode')) {
            $this->merge(['location_mode' => 'gps']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isManual = $this->input('location_mode') === 'manual';

        return [
            'location_mode' => ['required', Rule::in(['gps', 'manual'])],
            'arrived_with' => ['nullable', 'string', 'max:255'],
            'arrived_alone' => ['nullable', 'boolean'],
            'detected_latitude' => [
                Rule::requiredIf(! $isManual),
                'nullable',
                'numeric',
                'between:-90,90',
            ],
            'detected_longitude' => [
                Rule::requiredIf(! $isManual),
                'nullable',
                'numeric',
                'between:-180,180',
            ],
            'location_accuracy' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'street_offset' => ['nullable', 'integer', 'between:-'.LocationAdjuster::MAX_STREET_OFFSET.','.LocationAdjuster::MAX_STREET_OFFSET],
            'number_offset' => ['nullable', 'integer', 'between:-'.LocationAdjuster::MAX_NUMBER_OFFSET.','.LocationAdjuster::MAX_NUMBER_OFFSET],
            'manual_street' => [
                Rule::requiredIf($isManual),
                'nullable',
                'string',
                'max:255',
            ],
            'manual_house_number' => [
                Rule::requiredIf($isManual),
                'nullable',
                'string',
                'max:32',
            ],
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
            'manual_street.required' => __('messages.work.errors.manual_location_required'),
            'manual_house_number.required' => __('messages.work.errors.manual_location_required'),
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

                if ($arrivedWith === '' && ! $arrivedAlone) {
                    $validator->errors()->add(
                        'arrived_with',
                        __('messages.work.errors.with_or_alone'),
                    );
                }

                if ($this->input('location_mode') === 'gps' && ! $this->boolean('location_confirmed')) {
                    $validator->errors()->add(
                        'location_confirmed',
                        __('messages.work.errors.location_required'),
                    );
                }
            },
        ];
    }
}
