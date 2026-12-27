<?php

namespace App\Http\Requests;

use App\Models\WorkSession;
use App\Support\LocationAdjuster;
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
            'detected_latitude' => ['required', 'numeric', 'between:-90,90'],
            'detected_longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'street_offset' => ['nullable', 'integer', 'between:-'.LocationAdjuster::MAX_STREET_OFFSET.','.LocationAdjuster::MAX_STREET_OFFSET],
            'number_offset' => ['nullable', 'integer', 'between:-'.LocationAdjuster::MAX_NUMBER_OFFSET.','.LocationAdjuster::MAX_NUMBER_OFFSET],
            'location_confirmed' => ['accepted'],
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
            'location_confirmed.accepted' => __('messages.work.errors.location_required'),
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
            },
        ];
    }
}
