<?php

namespace App\Http\Requests;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task
            ? $this->user()->can('update', $task)
            : $this->user()->can('create', Task::class);
    }

    protected function prepareForValidation(): void
    {
        if ($task = $this->route('task')) {
            $this->mergeIfMissing([
                'start_date' => $task->start_date?->format('Y-m-d'),
                'end_date' => $task->end_date?->format('Y-m-d'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'assignee_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where(
                    fn (Builder $query) => $query->whereIn('id', User::activeStaff()->select('id'))
                ),
            ],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('start_date'), ['after_or_equal:start_date'])],
        ];
    }

    public function messages(): array
    {
        return [
            'assignee_id.exists' => __('Please select an active staff member.'),
        ];
    }
}
