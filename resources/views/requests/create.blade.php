@extends('layouts.app')

@section('content')
    <x-page-header :title="__('New Request')" />

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <x-select name="type" :label="__('Request Type')" :placeholder="__('Choose...')" required
                :options="collect($types)->mapWithKeys(fn ($type) => [$type => __(Str::headline($type))])->all()" />

            <x-textarea name="description" :label="__('Description')" required />

            <div>
                <label for="documents" class="block text-sm font-medium text-slate-700 mb-1">{{ __('Supporting documents') }}</label>
                <input id="documents" type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm">
                <p class="mt-1 text-xs text-slate-500">{{ __('PDF, JPG or PNG. Up to 3 files, 5 MB each.') }}</p>
                @error('documents') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('documents.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <x-button>{{ __('Submit Request') }}</x-button>
        </form>
    </x-card>
@endsection