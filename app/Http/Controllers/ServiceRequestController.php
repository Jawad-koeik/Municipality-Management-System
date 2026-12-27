<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceRequestRequest;
use App\Http\Requests\UpdateServiceRequestStatusRequest;
use App\Models\ServiceRequest;
use App\Notifications\StatusChanged;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ServiceRequest::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(ServiceRequest::STATUS_TRANSITIONS))],
            'type' => ['nullable', Rule::in(ServiceRequest::TYPES)],
            'date' => ['nullable', 'date'],
        ]);

        $isCitizen = $request->user()->isCitizen();

        $serviceRequests = ServiceRequest::visibleTo($request->user())
            ->with('citizen.user')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('submission_date', $date))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('id', $search)
                        ->orWhereHas('citizen.user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('submission_date', $isCitizen ? 'desc' : 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('requests.index', compact('serviceRequests'));
    }

    public function create(): View
    {
        Gate::authorize('create', ServiceRequest::class);

        return view('requests.create', ['types' => ServiceRequest::TYPES]);
    }

    public function store(StoreServiceRequestRequest $request, DocumentService $documents): RedirectResponse
    {
        $serviceRequest = DB::transaction(function () use ($request, $documents) {
            $serviceRequest = $request->user()->citizen->requests()->create([
                'type' => $request->validated('type'),
                'description' => $request->validated('description'),
                'submission_date' => now(),
            ]);

            foreach ($request->file('documents', []) as $file) {
                $documents->store($file, $serviceRequest, $request->user());
            }

            return $serviceRequest;
        });

        // New in Step 8: sent after the data is saved. "null" means there is no previous status.
        $request->user()->notify(new StatusChanged($serviceRequest, null, $serviceRequest->status));

        return redirect()->route('requests.show', $serviceRequest)
            ->with('success', __('Your request was submitted. Reference number: :number', ['number' => $serviceRequest->id]));
    }

    public function show(ServiceRequest $serviceRequest): View
    {
        Gate::authorize('view', $serviceRequest);

        return view('requests.show', compact('serviceRequest'));
    }

    public function updateStatus(UpdateServiceRequestStatusRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $status = $request->validated('status');
        $note = $request->validated('note');

        // Saves the status, records the history and notifies the citizen
        $serviceRequest->transitionTo(
            $status,
            $request->user(),
            $note,
            $status === 'rejected' ? ['rejection_reason' => $note] : [],
        );

        return back()->with('success', __('Status updated.'));
    }
}
