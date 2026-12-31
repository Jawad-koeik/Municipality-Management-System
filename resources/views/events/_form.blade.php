{{-- Fields shared by the create and edit pages. $event is null when creating. --}}
@php
    $event ??= null;
    $audienceOptions = array_map(fn ($label) => __($label), \App\Models\Event::AUDIENCES);
@endphp

<x-input name="title" :label="__('Event title')" :value="$event?->title" maxlength="150" dir="auto" required />

<x-textarea name="description" :label="__('Event text')" :value="$event?->description" rows="6" maxlength="5000" dir="auto" required />

<x-input
    name="date"
    type="datetime-local"
    :label="__('Date and time')"
    :value="$event?->date->format('Y-m-d\TH:i')"
    :min="$event ? null : today()->format('Y-m-d\TH:i')"
    required
/>

<x-select
    name="target_audience"
    :label="__('Who is it for?')"
    :options="$audienceOptions"
    :value="$event?->target_audience"
    :placeholder="__('Choose who can see it')"
    required
/>

<div>
    <x-select
        name="department_id"
        :label="__('Department')"
        :options="$departments"
        :value="$event?->department_id"
        :placeholder="__('All departments')"
    />
    <p class="mt-1 text-xs text-slate-500">
        {{ __('Only for staff notices. Leave it empty to reach all staff.') }}
    </p>
</div>
