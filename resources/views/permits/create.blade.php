@extends('layouts.app')

@section('title', __('Apply for a Permit'))

@section('content')
    @php
        $typeLabels = [
            'business' => __('Business Permit'),
            'construction' => __('Construction Permit'),
            'vehicle' => __('Vehicle Permit'),
            'event' => __('Event Permit'),
        ];
    @endphp

    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900 text-start">
                {{ __('Apply for a Permit') }}
            </h1>
            <p class="mt-1 text-sm text-slate-600 text-start">
                {{ __('Select a permit type and upload at least one supporting document.') }}
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 text-start" role="alert">
                {{ __('Please fix the errors below and try again.') }}
            </div>
        @endif

        <form method="POST"
              action="{{ route('permits.store') }}"
              enctype="multipart/form-data"
              class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm space-y-6">
            @csrf

            <div>
                <label for="type" class="block text-sm font-medium text-slate-700 text-start">
                    {{ __('Permit Type') }} <span class="text-red-600">*</span>
                </label>
                <select id="type"
                        name="type"
                        required
                        class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    <option value="">{{ __('Select a permit type') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(old('type') === $type)>
                            {{ $typeLabels[$type] ?? __(ucfirst($type)) }}
                        </option>
                    @endforeach
                </select>
                @error('type')
                    <p class="mt-1 text-sm text-red-600 text-start">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="documents" class="block text-sm font-medium text-slate-700 text-start">
                    {{ __('Supporting Documents') }} <span class="text-red-600">*</span>
                </label>
                <input id="documents"
                       name="documents[]"
                       type="file"
                       multiple
                       accept=".pdf,.jpg,.jpeg,.png"
                       required
                       class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 file:me-4 file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800 hover:file:bg-slate-200" />
                <p class="mt-1 text-xs text-slate-500 text-start">
                    {{ __('Upload one or more PDF, JPG, or PNG files (max 5 MB each).') }}
                </p>
                @error('documents')
                    <p class="mt-1 text-sm text-red-600 text-start">{{ $message }}</p>
                @enderror
                @foreach ($errors->get('documents.*') as $fileErrors)
                    @foreach ($fileErrors as $error)
                        <p class="mt-1 text-sm text-red-600 text-start">{{ $error }}</p>
                    @endforeach
                @endforeach
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                <a href="{{ route('dashboard') }}"
                   class="rounded border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ __('Cancel') }}
                </a>
                <button type="submit"
                        class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">
                    {{ __('Submit Application') }}
                </button>
            </div>
        </form>
    </div>
@endsection