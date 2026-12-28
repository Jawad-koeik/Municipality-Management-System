<?php

namespace App\Http\Requests;

use App\Models\ServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequestStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('serviceRequest'));
    }

    public function rules(): array
    {
        $current = $this->route('serviceRequest')->status;

        return [
            // Only the moves the workflow allows from the current status
            'status' => ['required', Rule::in(ServiceRequest::STATUS_TRANSITIONS[$current] ?? [])],
            // A rejection must be explained
            'note' => ['nullable', 'required_if:status,rejected', 'string', 'max:1000'],
        ];
    }
}
