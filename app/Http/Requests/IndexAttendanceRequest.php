<?php

namespace App\Http\Requests;

use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'viewAny',
            Attendance::class
        ) ?? false;
    }

    public function rules(): array
    {
        $canViewAll = $this->user()->can(
            'viewAll',
            Attendance::class
        );

        return [
            'employee_id' => $canViewAll
                ? [
                    'nullable',
                    'integer',
                    Rule::exists('employees', 'id'),
                ]
                : ['missing'],

            'date' => [
                'nullable',
                'date_format:Y-m-d',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_id.integer' => __('Please select a valid employee.'),
            'employee_id.exists' => __('Please select a valid employee.'),
            'employee_id.missing' => __('You cannot filter by another employee.'),
            'date.date_format' => __('Please enter a valid date.'),
        ];
    }
}
