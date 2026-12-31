<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }

    public function rules(): array
    {
        $current = $this->route('project')->status;

        return [
            'status' => ['required', 'string', Rule::in(Project::STATUS_TRANSITIONS[$current] ?? [])],
            'note' => ['nullable', 'required_if:status,on_hold,cancelled', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => __('Please choose a valid status.'),
            'status.string' => __('Please choose a valid status.'),
            'status.in' => __('Please choose a valid status.'),
            'note.required_if' => __('A note is required when putting a project on hold or cancelling it.'),
            'note.max' => __('The note is too long.'),
        ];
    }
}
