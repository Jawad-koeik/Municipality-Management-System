@extends('layouts.app')

@section('title', '404 - ' . __('Municipality Management System'))

@section('content')
<div class="max-w-lg mx-auto text-center py-16">
    <p class="text-5xl font-bold text-slate-300 mb-4">404</p>
    <p class="text-slate-700 mb-6">{{ __('The page you are looking for was not found.') }}</p>
    <x-button :href="url('/')" variant="secondary">{{ __('Back to home') }}</x-button>
</div>
@endsection
