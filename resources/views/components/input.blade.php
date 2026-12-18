{{--
    Text-like input with label + validation error:
    <x-input name="national_id" :label="__('National ID')" required />
    <x-input name="date_of_birth" type="date" :label="__('Date of Birth')" :value="$citizen->date_of_birth?->format('Y-m-d')" />
    <x-input name="document" type="file" :label="__('Document')" />
--}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null])

@php $id = $attributes->get('id', $name); @endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-slate-700 mb-1">
            {{ $label }}@if ($attributes->has('required'))<span class="text-red-600"> *</span>@endif
        </label>
    @endif

    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password' && $type !== 'file') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        {{ $attributes->except('id')->merge(['class' => 'w-full rounded-md border px-3 py-2 text-sm focus:border-slate-500 focus:outline-none '.($errors->has($name) ? 'border-red-400' : 'border-slate-300')]) }}>

    @if ($help)
        <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
    @endif

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
