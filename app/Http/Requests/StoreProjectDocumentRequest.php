<?php

namespace App\Http\Requests;

use App\Services\DocumentService;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'document' => ['required', ...DocumentService::RULES],
        ];
    }

    public function messages(): array
    {
        return [
            'document.mimes' => __('Files must be PDF, JPG or PNG.'),
            'document.max' => __('Each file must be 5 MB or smaller.'),
        ];
    }
}
