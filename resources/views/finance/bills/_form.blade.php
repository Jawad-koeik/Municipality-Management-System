@php $isEdit = $bill !== null; @endphp

<div>
    <label class="block text-sm font-medium mb-1">{{ __('Citizen') }}</label>
    @if ($isEdit)
        <p class="px-3 py-2 bg-slate-100 rounded">
            {{ $bill->citizen?->user?->name }} — {{ $bill->citizen?->national_id }}
        </p>
    @else
        <select name="citizen_id" class="w-full border rounded px-3 py-2">
            @foreach ($citizens as $c)
                <option value="{{ $c->id }}" @selected(old('citizen_id') == $c->id)>
                    {{ $c->user?->name }} — {{ $c->national_id }}
                </option>
            @endforeach
        </select>
    @endif
    @error('citizen_id') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
</div>

<div>
    <label class="block text-sm font-medium mb-1">{{ __('Type') }}</label>
    <select name="bill_type" class="w-full border rounded px-3 py-2">
        @foreach (['property_tax', 'water', 'electricity', 'waste', 'permit_fee'] as $t)
            <option value="{{ $t }}" @selected(old('bill_type', $bill->bill_type ?? '') === $t)>
                {{ $t }}
            </option>
        @endforeach
    </select>
    @error('bill_type') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
</div>

<div>
    <label class="block text-sm font-medium mb-1">{{ __('Amount') }}</label>
    <input type="number" step="0.01" min="0.01" name="amount"
           value="{{ old('amount', $bill->amount ?? '') }}"
           class="w-full border rounded px-3 py-2">
    @error('amount') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
</div>

<div>
    <label class="block text-sm font-medium mb-1">{{ __('Description') }}</label>
    <input type="text" name="description"
           value="{{ old('description', $bill->description ?? '') }}"
           class="w-full border rounded px-3 py-2">
    @error('description') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="block text-sm font-medium mb-1">{{ __('Period start') }}</label>
        <input type="date" name="period_start"
               value="{{ old('period_start', $bill?->period_start?->format('Y-m-d')) }}"
               class="w-full border rounded px-3 py-2">
        @error('period_start') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">{{ __('Period end') }}</label>
        <input type="date" name="period_end"
               value="{{ old('period_end', $bill?->period_end?->format('Y-m-d')) }}"
               class="w-full border rounded px-3 py-2">
        @error('period_end') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <label class="block text-sm font-medium mb-1">{{ __('Due date') }}</label>
    <input type="date" name="due_date"
           value="{{ old('due_date', $bill?->due_date?->format('Y-m-d')) }}"
           class="w-full border rounded px-3 py-2">
    @error('due_date') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
</div>