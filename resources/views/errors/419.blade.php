@extends('layouts.app')

@section('title', '419 - ' . __('Municipality Management System'))

@section('content')
<div class="max-w-lg mx-auto text-center py-16">
    <p class="text-5xl font-bold text-slate-300 mb-4">419</p>
    <p class="text-slate-700 mb-6">{{ __('Your session has expired. Please refresh and try again.') }}</p>
    <x-button :href="url('/')" variant="secondary">{{ __('Back to home') }}</x-button>
</div>
@endsection
