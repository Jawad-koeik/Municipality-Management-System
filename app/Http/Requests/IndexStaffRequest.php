<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class IndexStaffRequest extends StaffRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'role_id' => ['nullable', 'integer', $this->staffRoleExists()],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ];
    }
}
