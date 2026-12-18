{{-- <x-status-badge :status="$request->status" />  Shared colours for every module's statuses. --}}
@props(['status'])

@php
    $color = match ($status) {
        'approved', 'completed', 'paid', 'done', 'processed', 'active' => 'bg-green-100 text-green-800',
        'rejected', 'failed', 'cancelled', 'expired', 'suspended' => 'bg-red-100 text-red-800',
        'in_review', 'under_review', 'in_progress', 'review' => 'bg-sky-100 text-sky-800',
        'on_hold', 'refunded', 'inactive' => 'bg-amber-100 text-amber-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-block rounded-full px-2.5 py-0.5 text-xs font-medium $color"]) }}>
    {{ __(Str::headline($status)) }}
</span>
