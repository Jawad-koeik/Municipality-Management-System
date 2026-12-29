<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidStatusTransition;
use App\Models\Department;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    /**
     * Display all projects with optional filters.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Project::class);

        $query = Project::with('department');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $projects = $query->latest()->paginate(10)->withQueryString();

        $departments = Department::orderBy('name')->get();

        return view('projects.index', compact(
            'projects',
            'departments'
        ));
    }

    /**
     * Show the form for creating a project.
     */
    public function create()
    {
        Gate::authorize('create', Project::class);

        $departments = Department::orderBy('name')->get();

        return view('projects.create', compact('departments'));
    }

    /**
     * Store a new project.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', Project::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'department_id' => ['required', 'exists:departments,id'],
            'budget' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
        ]);

        $project = Project::create($validated);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', __('Project created successfully.'));
    }

    /**
     * Display a project.
     */
    public function show(Project $project)
    {
        Gate::authorize('view', $project);

        $project->load(['department', 'tasks', 'documents']);

        return view('projects.show', compact('project'));
    }

    /**
     * Change a project's status through its allowed workflow.
     */
    public function updateStatus(Request $request, Project $project)
    {
        Gate::authorize('update', $project);

        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                'in:'.implode(',', array_keys(Project::STATUS_TRANSITIONS)),
            ],
            'note' => [
                'nullable',
                'string',
                'required_if:status,on_hold,cancelled',
            ],
        ]);

        $status = $validated['status'];
        $note = $validated['note'] ?? null;

        try {
            $project->transitionTo($status, $request->user(), $note);
        } catch (InvalidStatusTransition $exception) {
            throw ValidationException::withMessages([
                'status' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('success', __('Project status updated successfully.'));
    }

    /**
     * Show the form for editing a project.
     */
    public function edit(Project $project)
    {
        Gate::authorize('update', $project);

        $departments = Department::orderBy('name')->get();

        return view('projects.edit', compact(
            'project',
            'departments'
        ));
    }

    /**
     * Update a project.
     */
    public function update(Request $request, Project $project)
    {
        Gate::authorize('update', $project);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'department_id' => ['required', 'exists:departments,id'],
            'budget' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
        ]);

        $project->update($validated);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', __('Project updated successfully.'));
    }

    /**
     * Soft delete a project.
     */
    public function destroy(Project $project)
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', __('Project deleted successfully.'));
    }
}
