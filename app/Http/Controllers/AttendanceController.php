<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectAttendanceRequest;
use App\Http\Requests\IndexAttendanceRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceController extends Controller
{
    public function index(IndexAttendanceRequest $request)
    {
        $user = $request->user();

        $filters = $request->validated();

        $canViewAll = $user->can('viewAll', Attendance::class);

        $ownEmployee = $user->employee;

        $today = now('Asia/Beirut')->toDateString();

        $query = Attendance::with([
            'employee' => function ($employeeQuery) {
                $employeeQuery->withTrashed()
                    ->with(['user', 'department']);
            },
        ]);

        if (! $canViewAll) {

            $query->where(
                'employee_id',
                $ownEmployee?->id
            );

        } elseif (! empty($filters['employee_id'])) {

            $query->where(
                'employee_id',
                $filters['employee_id']
            );
        }

        if (! empty($filters['date'])) {
            $query->whereDate('date', $filters['date']);
        }

        $attendanceRecords = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($filters);

        $employees = $canViewAll
            ? Employee::withTrashed()
                ->with('user')
                ->get()
                ->sortBy(fn ($employee) => $employee->user->name)
                ->values()
            : collect();

        $todayAttendance = $ownEmployee
            ? Attendance::where('employee_id', $ownEmployee->id)
                ->whereDate('date', $today)
                ->first()
            : null;

        return view('attendance.index', compact(
            'attendanceRecords',
            'employees',
            'todayAttendance',
            'ownEmployee',
            'canViewAll',
            'today'
        ));
    }

    public function checkIn(
        Request $request,
        AttendanceService $service
    ) {
        Gate::authorize('checkIn', Attendance::class);

        $service->checkIn($request->user());

        return redirect()
            ->route('attendance.index')
            ->with('success', __('Checked in successfully.'));
    }

    public function checkOut(
        Request $request,
        AttendanceService $service
    ) {
        Gate::authorize('checkOut', Attendance::class);

        $service->checkOut($request->user());

        return redirect()
            ->route('attendance.index')
            ->with('success', __('Checked out successfully.'));
    }

    public function edit(Attendance $attendance)
    {
        Gate::authorize('update', $attendance);

        if (! $attendance->check_in || $attendance->check_out) {
            return redirect()
                ->route('attendance.index')
                ->withErrors([
                    'attendance' => __('Only attendance records with a missed check-out can be corrected.'),
                ]);
        }

        $attendance->load([
            'employee' => function ($query) {
                $query->withTrashed()->with('user');
            },
        ]);

        return view('attendance.edit', compact('attendance'));
    }

    public function correct(
        CorrectAttendanceRequest $request,
        Attendance $attendance,
        AttendanceService $service
    ) {
        $service->correctCheckOut(
            $request->user(),
            $attendance,
            $request->validated('check_out')
        );

        return redirect()
            ->route('attendance.index')
            ->with('success', __('Attendance corrected successfully.'));
    }
}
