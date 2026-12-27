<?php

namespace App\Http\Requests;

use App\Models\ServiceRequest;
use App\Services\DocumentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ServiceRequest::class);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(ServiceRequest::TYPES)],
            'description' => ['required', 'string', 'max:2000'],
            'documents' => ['nullable', 'array', 'max:3'],
            'documents.*' => DocumentService::RULES, // applies to each file
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => __('Please choose a request type.'),
            'type.in' => __('Please choose a request type.'),
            'description.required' => __('Please enter a description.'),
            'description.max' => __('The description is too long.'),
            'documents.max' => __('You can upload up to 3 files.'),
            'documents.*.mimes' => __('Files must be PDF, JPG or PNG.'),
            'documents.*.max' => __('Each file must be 5 MB or smaller.'),
        ];
    }
}
