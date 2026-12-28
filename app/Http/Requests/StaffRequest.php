<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class StaffRequest extends FormRequest
{
    /** Same values as the users.status column. */
    public const STATUSES = ['active', 'inactive', 'suspended'];

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** Any role except citizen (BR-01: citizens register themselves). */
    protected function staffRoleExists(): Exists
    {
        return Rule::exists('roles', 'id')->whereIn('slug', Role::STAFF);
    }

    public function messages(): array
    {
        return [
            'required' => __('This field is required.'),
            'integer' => __('Please select a valid option.'),
            'string' => __('This field must contain text.'),

            'name.max' => __('Name cannot exceed 255 characters.'),
            'search.max' => __('Search cannot exceed 100 characters.'),

            'email.email' => __('Please enter a valid email address.'),
            'email.max' => __('Email cannot exceed 255 characters.'),
            'email.unique' => __('This email is already used by another account.'),

            'role_id.exists' => __('Please select a valid staff role.'),
            'role_id.missing' => __('You cannot change your own role.'),
            'department_id.exists' => __('Please select a valid department.'),

            'password.min' => __('Password must be at least 8 characters.'),
            'password.confirmed' => __('The two passwords do not match.'),

            'status.in' => __('Please select a valid option.'),
            'status.missing' => __('You cannot change the status of your own account.'),
        ];
    }
}
