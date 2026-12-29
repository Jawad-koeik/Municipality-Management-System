<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePermitRequest;
use App\Models\Permit;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class PermitController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Permit::class);

        $permits = Permit::visibleTo($request->user())
            ->latest('id')
            ->paginate(10);

        return view('permits.index', [
            'permits' => $permits,
        ]);
    }

    public function show(Permit $permit): View
    {
        Gate::authorize('view', $permit);

        $permit->load(['documents', 'statusHistories', 'reviewer']);

        $rejectionReason = null;
        if ($permit->status === 'rejected') {
            $rejectionReason = $permit->rejection_reason
                ?: $permit->statusHistories->firstWhere('to_status', 'rejected')?->note;
        }

        return view('permits.show', [
            'permit' => $permit,
            'rejectionReason' => $rejectionReason,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Permit::class);
        abort_if($request->user()->citizen === null, 403);

        return view('permits.create', [
            'types' => Permit::TYPES,
        ]);
    }

    public function store(StorePermitRequest $request, DocumentService $documents): RedirectResponse
    {
        $citizen = $request->user()->citizen;
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $documents, $citizen, &$storedPaths): Permit {
                $permit = Permit::create([
                    'type' => $request->validated('type'),
                    'applicant_id' => $citizen->id,
                ]);

                foreach ($request->file('documents', []) as $file) {
                    $document = $documents->store($file, $permit, $request->user());
                    $storedPaths[] = $document->path;
                }

                return $permit;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk(DocumentService::DISK)->delete($storedPaths);
            }

            throw $exception;
        }

        return redirect()
            ->route('permits.create')
            ->with('success', __('Permit application submitted successfully.'));
    }
}
