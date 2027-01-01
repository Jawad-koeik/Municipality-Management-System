@extends('layouts.app')

@section('title', __('New Bill'))

@section('content')
    <h1 class="text-2xl font-bold mb-6">{{ __('New Bill') }}</h1>

    <form method="POST" action="{{ route('finance.bills.store') }}"
          class="bg-white p-6 rounded border space-y-4 max-w-lg">
        @csrf

        @include('finance.bills._form', ['bill' => null])

        <button class="px-4 py-2 rounded bg-slate-900 text-white hover:bg-slate-800">
            {{ __('Save') }}
        </button>
    </form>
@endsection