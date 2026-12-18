@props(['type' => 'info'])

@php
    $styles = [
        'success' => 'bg-green-50 border-green-200 text-green-800',
        'error' => 'bg-red-50 border-red-200 text-red-800',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
        'info' => 'bg-sky-50 border-sky-200 text-sky-800',
    ][$type] ?? 'bg-slate-50 border-slate-200 text-slate-800';
@endphp

<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => "border rounded-md px-4 py-3 text-sm $styles"]) }}>
    {{ $slot }}
</div>
