<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexStaffRequest;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(IndexStaffRequest $request): View
    {
        $filters = $request->validated();

        $staff = User::query()
            ->with(['role', 'department'])
            ->whereIn('role_id', $this->staffRoles()->modelKeys())
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(
                fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
            ))
            ->when($filters['role_id'] ?? null, fn ($query, $roleId) => $query->where('role_id', $roleId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->appends($filters);

        return view('staff.index', [
            'staff' => $staff,
            'roles' => $this->staffRoles(),
        ]);
    }

    public function create(): View
    {
        return view('staff.create', [
            'roles' => $this->staffRoles(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        User::create([...$request->validated(), 'status' => 'active']);

        return redirect()
            ->route('staff.index')
            ->with('success', __('Staff account created successfully.'));
    }

    public function edit(User $user): View
    {
        // Citizen accounts are not managed here.
        abort_unless($user->isStaff(), 404);

        return view('staff.edit', [
            'user' => $user,
            'roles' => $this->staffRoles(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateStaffRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // An empty password field means "keep the current password".
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('staff.index')
            ->with('success', __('Staff account updated successfully.'));
    }

    /** @return Collection<int, Role> */
    private function staffRoles(): Collection
    {
        return Role::whereIn('slug', Role::STAFF)->orderBy('id')->get();
    }
}
