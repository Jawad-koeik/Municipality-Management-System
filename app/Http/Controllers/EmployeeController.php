<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexEmployeeRequest;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class EmployeeController extends Controller
{
    public function index(IndexEmployeeRequest $request)
    {
        $filters = $request->validated();

        $query = Employee::with(['user', 'department']);

        if (isset($filters['search']) && $filters['search'] !== '') {

            $query->whereHas('user', function ($userQuery) use ($filters) {

                $userQuery->where(
                    'name',
                    'like',
                    '%'.$filters['search'].'%'
                );
            });
        }

        if (! empty($filters['department_id'])) {

            $query->where(
                'department_id',
                $filters['department_id']
            );
        }

        $employees = $query->latest('id')
            ->paginate(15)
            ->appends($filters);

        $departments = Department::orderBy('name')->get();

        return view('employees.index', compact(
            'employees',
            'departments'
        ));
    }

    public function create()
    {
        Gate::authorize('create', Employee::class);

        $users = User::whereHas('role', function ($query) {
            $query->whereIn('slug', Role::STAFF);
        })
            ->whereDoesntHave('employee', function ($query) {
                $query->withTrashed();
            })
            ->orderBy('name')
            ->get();

        $departments = Department::orderBy('name')->get();

        return view('employees.create', compact(
            'users',
            'departments'
        ));
    }

    public function store(StoreEmployeeRequest $request)
    {
        Employee::create($request->validated());

        return redirect()
            ->route('employees.index')
            ->with('success', __('Employee created successfully.'));
    }

    public function show(Employee $employee)
    {
        Gate::authorize('view', $employee);

        $employee->load(['user', 'department']);

        return view('employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        Gate::authorize('update', $employee);

        $employee->load(['user', 'department']);

        $departments = Department::orderBy('name')->get();

        return view('employees.edit', compact(
            'employee',
            'departments'
        ));
    }

    public function update(
        UpdateEmployeeRequest $request,
        Employee $employee
    ) {
        $employee->update($request->validated());

        return redirect()
            ->route('employees.index')
            ->with('success', __('Employee updated successfully.'));
    }

    public function destroy(Employee $employee)
    {
        Gate::authorize('delete', $employee);

        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', __('Employee deleted successfully.'));
    }
}
