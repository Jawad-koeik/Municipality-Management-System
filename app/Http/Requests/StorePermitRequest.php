<?php

namespace App\Http\Requests;

use App\Models\Permit;
use App\Services\DocumentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePermitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->citizen !== null
            && $user->can('create', Permit::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(Permit::TYPES)],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['required', ...DocumentService::RULES],
        ];
    }
}
