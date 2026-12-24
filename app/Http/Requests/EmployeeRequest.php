<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class EmployeeRequest extends FormRequest
{
    public function messages(): array
    {
        return [
            'required' => __('This field is required.'),
            'integer' => __('Please select a valid option.'),
            'string' => __('This field must contain text.'),

            'position.max' => __('Position cannot exceed 100 characters.'),
            'search.max' => __('Search cannot exceed 100 characters.'),

            'user_id.exists' => __('Please select a valid staff account.'),
            'user_id.unique' => __('This account already has an employee record.'),
            'user_id.missing' => __('The staff account cannot be changed.'),

            'department_id.exists' => __('Please select a valid department.'),

            'hire_date.date_format' => __('Please enter a valid hire date.'),

            'salary.numeric' => __('Salary must be a number.'),
            'salary.decimal' => __('Salary cannot have more than two decimal places.'),
            'salary.min' => __('Salary cannot be negative.'),
            'salary.max' => __('Salary exceeds the allowed maximum.'),
        ];
    }
}
