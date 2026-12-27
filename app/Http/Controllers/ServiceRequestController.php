<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceRequestRequest;
use App\Http\Requests\UpdateServiceRequestStatusRequest;
use App\Models\ServiceRequest;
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
            ->with('citizen.user') // load names in advance, not one query per row
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('submission_date', $date))
            ->when($filters['search'] ?? null, function ($query, $search) {
                // The outer where() puts brackets around the OR
                $query->where(function ($q) use ($search) {
                    $q->where('id', $search)
                        ->orWhereHas('citizen.user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
                });
            })
            // Citizens see newest first; staff handle the oldest first
            ->orderBy('submission_date', $isCitizen ? 'desc' : 'asc')
            ->paginate(10)
            ->withQueryString(); // keep filters on page 2

        return view('requests.index', compact('serviceRequests'));
    }

    public function updateStatus(UpdateServiceRequestStatusRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $status = $request->validated('status');
        $note = $request->validated('note');

        $serviceRequest->transitionTo(
            $status,
            $request->user(),
            $note,
            $status === 'rejected' ? ['rejection_reason' => $note] : [],
        );

        return back()->with('success', __('Status updated.'));
    }

    // The empty submission form
    public function create(): View
    {
        Gate::authorize('create', ServiceRequest::class);

        return view('requests.create', ['types' => ServiceRequest::TYPES]);
    }

    // One request
    public function show(ServiceRequest $serviceRequest): View
    {
        Gate::authorize('view', $serviceRequest);

        return view('requests.show', compact('serviceRequest'));
    }

    public function store(StoreServiceRequestRequest $request, DocumentService $documents): RedirectResponse
    {
        // Transaction: if a database write fails, the whole request is rolled back
        $serviceRequest = DB::transaction(function () use ($request, $documents) {
            // The owner comes from the logged-in user, never from the form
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

        return redirect()->route('requests.show', $serviceRequest)
            ->with('success', __('Your request was submitted. Reference number: :number', ['number' => $serviceRequest->id]));
    }
}
