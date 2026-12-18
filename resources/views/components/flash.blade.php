{{-- Flash messages. In controllers: return back()->with('success', __('Saved.'));  (also 'status' and 'error') --}}
@foreach (['success', 'status', 'error'] as $key)
    @if (session($key))
        <x-alert :type="$key === 'error' ? 'error' : 'success'" class="mb-6">{{ session($key) }}</x-alert>
    @endif
@endforeach
