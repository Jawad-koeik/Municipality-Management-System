<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Http\Requests\IndexEventRequest;
use App\Models\Department;
use App\Models\Event;
use App\Services\EventNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(private EventNotifier $notifier) {}

    /** One month: a calendar and a list of the same events. */
    public function index(IndexEventRequest $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $month = $request->month();

        $events = Event::visibleTo($request->user())
            ->whereBetween('date', [$month, $month->endOfMonth()])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        return view('events.index', compact('month', 'events'));
    }

    public function show(Event $event): View
    {
        Gate::authorize('view', $event);

        return view('events.show', compact('event'));
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.create', ['departments' => $this->departments()]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $event = DB::transaction(function () use ($request) {
            $event = Event::create([...$request->eventData(), 'created_by' => $request->user()->id]);
            $this->notifier->sync($event);

            return $event;
        });

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('Event published successfully.'));
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('events.edit', ['event' => $event, 'departments' => $this->departments()]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        DB::transaction(function () use ($request, $event) {
            $event->update($request->eventData());
            $this->notifier->sync($event);
        });

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('Event updated successfully.'));
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        DB::transaction(function () use ($event) {
            $this->notifier->remove($event);
            $event->delete();
        });

        return redirect()
            ->route('events.index', ['month' => $event->date->format('Y-m')])
            ->with('success', __('Event deleted successfully.'));
    }

    /** @return array<int, string> id => name in the current language */
    private function departments(): array
    {
        return Department::orderBy('name')->get()
            ->mapWithKeys(fn (Department $department) => [$department->id => $department->label()])
            ->all();
    }
}
