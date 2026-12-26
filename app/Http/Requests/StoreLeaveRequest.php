<?php

namespace App\Http\Requests;

use App\Models\LeaveRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isStaff()
            && $user->employee()->exists()
            && $user->can('create', LeaveRequest::class);
    }

    public function rules(): array
    {
        return [
            'type' => [
                'required',
                Rule::in(['annual', 'sick', 'unpaid', 'other']),
            ],

            'start_date' => [
                'bail',
                'required',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],

            'reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => __('Please select a leave type.'),

            'type.in' => __('Please select a valid leave type.'),

            'start_date.required' => __('Please enter a start date.'),

            'start_date.date_format' => __('Please enter a valid start date.'),

            'end_date.required' => __('Please enter an end date.'),

            'end_date.date_format' => __('Please enter a valid end date.'),

            'end_date.after_or_equal' => __('End date cannot be before start date.'),

            'reason.required' => __('Please enter a reason for the leave request.'),

            'reason.string' => __('The leave reason must be text.'),

            'reason.max' => __('The leave reason cannot exceed 2000 characters.'),
        ];
    }
}
