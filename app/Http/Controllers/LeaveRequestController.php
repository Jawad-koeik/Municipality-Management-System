<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewLeaveRequest;
use App\Http\Requests\StoreLeaveRequest;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Services\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LeaveRequest::class);

        $user = $request->user();

        $ownEmployee = $user->employee()->first();

        $canViewAll = Gate::allows(
            'viewAll',
            LeaveRequest::class
        );

        $canCreate = $user->isStaff()
            && $ownEmployee !== null
            && Gate::allows('create', LeaveRequest::class);

        $query = LeaveRequest::query()
            ->with([
                'employee' => fn ($query) => $query
                    ->withTrashed()
                    ->with(['user', 'department']),
                'reviewer',
            ]);

        if (! $canViewAll) {
            $query->where(
                'employee_id',
                $ownEmployee?->id
            );
        }

        $leaveRequests = $query
            ->latest('id')
            ->paginate(15);

        return view('leave-requests.index', compact(
            'leaveRequests',
            'canViewAll',
            'canCreate'
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', LeaveRequest::class);

        $user = $request->user();

        abort_unless(
            $user->isStaff()
                && $user->employee()->exists(),
            403
        );

        return view('leave-requests.create');
    }

    public function store(
        StoreLeaveRequest $request,
        LeaveRequestService $service
    ): RedirectResponse {
        $leaveRequest = $service->submit(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('leave-requests.show', $leaveRequest)
            ->with(
                'success',
                __('Leave request submitted successfully.')
            );
    }

    public function show(
        Request $request,
        LeaveRequest $leaveRequest
    ): View {
        Gate::authorize('view', $leaveRequest);

        $user = $request->user();

        $leaveRequest->load([
            'employee' => fn ($query) => $query
                ->withTrashed()
                ->with(['user', 'department']),
            'reviewer',
            'statusHistories',
        ]);

        $isRequester = $leaveRequest->employee?->user_id
            === $user->id;

        $canReview = $user->hasRole([
            Role::HR_MANAGER,
            Role::ADMIN,
        ])
            && ! $isRequester
            && $leaveRequest->status === 'pending'
            && Gate::allows('approve', $leaveRequest);

        $canCancel = $user->isStaff()
            && $user->employee()
                ->whereKey($leaveRequest->employee_id)
                ->exists()
            && $leaveRequest->status === 'pending'
            && Gate::allows('cancel', $leaveRequest);

        return view('leave-requests.show', compact(
            'leaveRequest',
            'canReview',
            'canCancel'
        ));
    }

    public function approve(
        ReviewLeaveRequest $request,
        LeaveRequest $leaveRequest,
        LeaveRequestService $service
    ): RedirectResponse {
        $validated = $request->validated();

        $service->approve(
            $request->user(),
            $leaveRequest,
            $validated['note'] ?? null
        );

        return redirect()
            ->route('leave-requests.show', $leaveRequest)
            ->with(
                'success',
                __('Leave request approved successfully.')
            );
    }

    public function reject(
        ReviewLeaveRequest $request,
        LeaveRequest $leaveRequest,
        LeaveRequestService $service
    ): RedirectResponse {
        $validated = $request->validated();

        $service->reject(
            $request->user(),
            $leaveRequest,
            $validated['note'] ?? null
        );

        return redirect()
            ->route('leave-requests.show', $leaveRequest)
            ->with(
                'success',
                __('Leave request rejected successfully.')
            );
    }

    public function cancel(
        Request $request,
        LeaveRequest $leaveRequest,
        LeaveRequestService $service
    ): RedirectResponse {
        Gate::authorize('cancel', $leaveRequest);

        $service->cancel(
            $request->user(),
            $leaveRequest
        );

        return redirect()
            ->route('leave-requests.show', $leaveRequest)
            ->with(
                'success',
                __('Leave request cancelled successfully.')
            );
    }
}
