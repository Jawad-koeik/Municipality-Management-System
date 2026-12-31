<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        // Even admins can only update their own tasks from My Tasks.
        return $task->assignee_id === $this->user()->id
            && $this->user()->can('updateStatus', $task)
            && $task->project()->exists();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(Task::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => __('Please choose a valid status.'),
            'status.string' => __('Please choose a valid status.'),
            'status.in' => __('Please choose a valid status.'),
        ];
    }
}
