{{-- <x-step-card :number="1" icon="user-plus" :title="__('Create your account')">Description</x-step-card> --}}
@props(['number', 'icon', 'title'])

<li {{ $attributes->merge(['class' => 'relative rounded-xl border border-slate-200 bg-slate-50 p-6 text-start']) }}>
    <div class="flex items-center gap-4">
        <span class="flex size-10 items-center justify-center rounded-full bg-brand-700 text-base font-bold text-white">
            {{ $number }}
        </span>
        <x-icon :name="$icon" class="size-6 text-brand-700" />
    </div>
    <h3 class="mt-5 text-lg font-semibold text-slate-900">{{ $title }}</h3>
    <p class="mt-2 text-sm text-slate-600">{{ $slot }}</p>
</li>
