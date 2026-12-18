{{-- Timeline of a record's status changes: <x-status-history :record="$permit" /> --}}
@props(['record'])

<ol class="space-y-3 text-sm">
    @forelse ($record->statusHistories()->with('actor')->get() as $entry)
        <li class="flex flex-wrap items-center gap-2">
            <x-status-badge :status="$entry->to_status" />
            <span class="text-slate-600">{{ $entry->created_at?->format('Y-m-d H:i') }}</span>
            @if ($entry->actor)
                <span class="text-slate-500">— {{ $entry->actor->name }}</span>
            @endif
            @if ($entry->note)
                <p class="w-full text-slate-700">{{ $entry->note }}</p>
            @endif
        </li>
    @empty
        <li class="text-slate-500">{{ __('No status changes yet.') }}</li>
    @endforelse
</ol>
