<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateStaffRequest extends StaffRequest
{
    public function authorize(): bool
    {
        // Citizen accounts are not managed here.
        abort_unless($this->route('user')->isStaff(), 404);

        return parent::authorize();
    }

    public function rules(): array
    {
        $account = $this->route('user');

        // Admins cannot lock themselves out. This is checked here and not in a policy,
        // because Gate::before lets an admin pass every policy.
        $isOwnAccount = $account->is($this->user());

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account)],
            'role_id' => $isOwnAccount ? ['missing'] : ['required', 'integer', $this->staffRoleExists()],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'status' => $isOwnAccount ? ['missing'] : ['required', Rule::in(self::STATUSES)],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
