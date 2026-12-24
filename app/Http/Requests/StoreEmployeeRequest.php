<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\Role;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends EmployeeRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Employee::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => [
                'bail',
                'required',
                'integer',

                Rule::exists('users', 'id')->whereIn(
                    'role_id',
                    Role::query()
                        ->whereIn('slug', Role::STAFF)
                        ->pluck('id')
                        ->all()
                ),

                Rule::unique('employees', 'user_id'),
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
