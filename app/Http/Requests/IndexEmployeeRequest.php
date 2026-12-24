<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Validation\Rule;

class IndexEmployeeRequest extends EmployeeRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Employee::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id'),
            ],
        ];
    }
}
