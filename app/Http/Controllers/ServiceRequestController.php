<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceRequestRequest;
use App\Models\ServiceRequest;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    // List: citizens get their own requests, clerks get all of them
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ServiceRequest::class);

        $serviceRequests = ServiceRequest::visibleTo($request->user())
            ->latest('submission_date')
            ->paginate(10);

        return view('requests.index', compact('serviceRequests'));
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
