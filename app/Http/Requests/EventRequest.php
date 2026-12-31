<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Used for both creating and editing an event. */
class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event ? $this->user()->can('update', $event) : $this->user()->can('create', Event::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            // An old event can still be corrected, so only a new one must not be in the past.
            'date' => ['required', 'date', ...($this->route('event') ? [] : ['after_or_equal:today'])],
            'target_audience' => ['required', Rule::in(array_keys(Event::AUDIENCES))],
            'department_id' => [
                'nullable',
                'prohibited_unless:target_audience,'.Event::FOR_STAFF,
                'integer',
                Rule::exists('departments', 'id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'date.after_or_equal' => __('The date of a new event cannot be in the past.'),
            'department_id.prohibited_unless' => __('Choose a department only for staff notices.'),
        ];
    }

    /**
     * No department sent means no department, also when the event had one before.
     *
     * @return array<string, mixed>
     */
    public function eventData(): array
    {
        return ['department_id' => null, ...$this->validated()];
    }
}
