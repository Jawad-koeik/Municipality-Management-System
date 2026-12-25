<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CorrectAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'update',
            $this->route('attendance')
        ) ?? false;
    }

    public function rules(): array
    {
        return [
            'check_out' => [
                'required',
                'date_format:H:i',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'check_out.required' => __('Please enter a check-out time.'),
            'check_out.date_format' => __('Please enter a valid check-out time.'),
        ];
    }
}
