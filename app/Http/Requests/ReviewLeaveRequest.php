<?php

namespace App\Http\Requests;

use App\Models\LeaveRequest;
use Illuminate\Foundation\Http\FormRequest;

class ReviewLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $leaveRequest = $this->route('leaveRequest');

        if (! $user || ! $leaveRequest instanceof LeaveRequest) {
            return false;
        }

        if ($this->routeIs('leave-requests.approve')) {
            return $user->can('approve', $leaveRequest);
        }

        if ($this->routeIs('leave-requests.reject')) {
            return $user->can('reject', $leaveRequest);
        }

        return false;
    }

    public function rules(): array
    {
        return [
            'note' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'note.string' => __('The review note must be text.'),

            'note.max' => __('The review note cannot exceed 2000 characters.'),
        ];
    }
}
