{{-- <x-empty-state :message="__('No requests yet.')" /> --}}
@props(['message'])

<div class="text-center py-12 text-sm text-slate-500 border border-dashed border-slate-300 rounded-lg">
    {{ $message }}
    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
