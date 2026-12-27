<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreStaffRequest extends StaffRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role_id' => ['required', 'integer', $this->staffRoleExists()],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
