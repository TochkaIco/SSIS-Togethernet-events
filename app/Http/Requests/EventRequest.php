<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\EventType;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class EventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->hasPermissionTo('create articles');
    }

    protected function prepareForValidation(): void
    {
        $event = $this->route('event');

        if ($event instanceof Event && ! $event->canEditCriticalFields()) {
            $this->mergeIfMissing(collect([
                'num_of_seats' => $event->num_of_seats,
                'paid_entry' => $event->paid_entry,
                'entry_fee' => $event->entry_fee,
                'one_hour_periods' => $event->one_hour_periods,
                'one_hour_periods_number' => $event->one_hour_periods_number,
                'interval_length' => $event->interval_length,
                'seating_rows' => $event->currentSeatingRowLengths(),
            ])->filter(fn (mixed $value) => ! is_null($value))->all());
        }

        $this->merge([
            // Converts "on" to true, and missing/null to false
            'paid_entry' => $this->boolean('paid_entry'),
            'one_hour_periods' => $this->boolean('one_hour_periods'),
            'allow_external_domains' => $this->boolean('allow_external_domains'),
            'is_hidden_event' => $this->boolean('is_hidden_event'),
            'links' => empty($this->links) ? [] : $this->links,
            'seat_booking_starts_at' => $this->input('seat_booking_starts_at') ?: null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => [Rule::requiredIf($this->event_type !== EventType::QR_TAG->value), 'nullable', 'string'],
            'room_name' => ['nullable', 'string', 'max:255'],
            'description' => [Rule::requiredIf($this->event_type !== EventType::QR_TAG->value), 'nullable', 'string', 'max:4000000'],
            'event_type' => ['required', Rule::enum(EventType::class)],
            'num_of_seats' => [
                'nullable',
                Rule::requiredIf($this->event_type !== EventType::QR_TAG->value),
                'integer',
                'min:1',
                function (string $attribute, $value, $fail) {
                    if ($this->event_type === EventType::LAN->value) {
                        $rowLengths = $this->input('seating_rows', []);
                        $expectedSeats = array_sum($rowLengths) * 2;
                        if ((int) $value !== $expectedSeats) {
                            $fail(
                                __('Number of seats must equal the total seats calculated from seating rows (:seats).', [
                                    'seats' => $expectedSeats,
                                ])
                            );
                        }
                    }
                },
            ],

            'paid_entry' => ['boolean'],
            'entry_fee' => ['nullable', 'required_if:paid_entry,true', 'integer', 'min:5'],

            'one_hour_periods' => ['boolean'],
            'one_hour_periods_number' => ['sometimes', 'required_if:one_hour_periods,true', 'integer', 'min:1'],
            'interval_length' => ['sometimes', 'required_if:one_hour_periods,true', 'integer', 'min:0'],

            'display_starts_at' => ['required', 'date'],
            'seat_booking_starts_at' => [
                'nullable',
                Rule::requiredIf($this->event_type === EventType::LAN->value),
                'date',
            ],
            'seating_rows' => [
                Rule::requiredIf($this->event_type === EventType::LAN->value),
                'sometimes',
                'array',
                'size:'.Event::SEATING_ROW_COUNT,
            ],
            'seating_rows.*' => ['integer', 'min:1', 'max:20'],
            'event_starts_at' => ['sometimes', 'required', 'date'],
            'event_ends_at' => [
                'sometimes',
                'required_if:one_hour_periods,false',
                'nullable',
                'date',
                'after:event_starts_at',
            ],

            'links' => ['nullable', 'array'],
            'links.*' => ['url', 'max:255'],
            'image' => [
                'nullable',
                File::types(['avif', 'jpeg', 'jpg', 'png', 'webp'])
                    ->max(12288),
            ],
            'allow_external_domains' => ['boolean'],
            'is_hidden_event' => ['boolean'],
        ];
    }
}
