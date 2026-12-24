<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends EmployeeRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'update',
            $this->route('employee')
        ) ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => [
                'missing',
            ],

            'position' => [
                'required',
                'string',
                'max:100',
            ],

            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id'),
            ],

            'hire_date' => [
                'required',
                'date_format:Y-m-d',
            ],

            'salary' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
        ];
    }
}
