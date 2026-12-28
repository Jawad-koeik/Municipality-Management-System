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
}
