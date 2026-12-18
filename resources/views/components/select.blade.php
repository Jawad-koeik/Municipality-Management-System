{{--
    <x-select name="type" :label="__('Type')" :options="['residency' => __('Residency'), 'birth' => __('Birth')]" :placeholder="__('Choose...')" required />
--}}
@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null])

@php
    $id = $attributes->get('id', $name);
    $selected = (string) old($name, $value);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-slate-700 mb-1">
            {{ $label }}@if ($attributes->has('required'))<span class="text-red-600"> *</span>@endif
        </label>
    @endif

    <select id="{{ $id }}" name="{{ $name }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        {{ $attributes->except('id')->merge(['class' => 'w-full rounded-md border bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none '.($errors->has($name) ? 'border-red-400' : 'border-slate-300')]) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
