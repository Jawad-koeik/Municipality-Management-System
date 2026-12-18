{{-- <x-service-card icon="users" :title="__('Citizen Services')" :href="route('register')">Short description</x-service-card> --}}
@props(['icon', 'title', 'href'])

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => 'group flex h-full flex-col rounded-xl border border-slate-200 bg-white p-6 text-start shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 motion-reduce:transition-none motion-reduce:hover:translate-y-0']) }}>
    <span class="flex size-12 items-center justify-center rounded-lg bg-brand-50 text-brand-700 transition-colors group-hover:bg-brand-700 group-hover:text-white">
        <x-icon :name="$icon" />
    </span>
    <h3 class="mt-5 text-lg font-semibold text-slate-900">{{ $title }}</h3>
    <p class="mt-2 flex-1 text-sm text-slate-600">{{ $slot }}</p>
    <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium text-brand-700" aria-hidden="true">
        {{ __('Open') }}
        <x-icon name="arrow" class="size-4 transition-transform group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5" />
    </span>
</a>
