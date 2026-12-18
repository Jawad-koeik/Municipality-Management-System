{{-- <x-textarea name="description" :label="__('Description')" rows="4" /> --}}
@props(['name', 'label' => null, 'value' => null])

@php $id = $attributes->get('id', $name); @endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-slate-700 mb-1">
            {{ $label }}@if ($attributes->has('required'))<span class="text-red-600"> *</span>@endif
        </label>
    @endif

    <textarea id="{{ $id }}" name="{{ $name }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        {{ $attributes->except('id')->merge(['rows' => 4, 'class' => 'w-full rounded-md border px-3 py-2 text-sm focus:border-slate-500 focus:outline-none '.($errors->has($name) ? 'border-red-400' : 'border-slate-300')]) }}>{{ old($name, $value) }}</textarea>

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
