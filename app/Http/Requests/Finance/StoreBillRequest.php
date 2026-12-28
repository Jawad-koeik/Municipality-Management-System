<?php

namespace App\Http\Requests\Finance;

use App\Models\Bill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Bill::class);
    }

    public function rules(): array
    {
        return [
            'citizen_id' => ['required', 'exists:citizens,id'],
            'bill_type' => ['required', Rule::in(['property_tax', 'water', 'electricity', 'waste', 'permit_fee'])],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
        ];
    }
}
