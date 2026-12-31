<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Task::class);

        $tasks = $request->user()->assignedTasks()
            ->whereHas('project')
            ->with('project')
            ->latest('id')
            ->paginate(15);

        return view('tasks.index', compact('tasks'));
    }

    public function create(Project $project): View
    {
        Gate::authorize('create', Task::class);

        return $this->taskForm($project);
    }

    public function store(SaveTaskRequest $request, Project $project): RedirectResponse
    {
        $project->tasks()->create($request->validated());

        return redirect()->route('projects.show', $project)
            ->with('success', __('Task created successfully.'));
    }

    public function edit(Project $project, Task $task): View
    {
        Gate::authorize('update', $task);

        return $this->taskForm($project, $task);
    }

    public function update(SaveTaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return redirect()->route('projects.show', $project)
            ->with('success', __('Task updated successfully.'));
    }

    public function destroy(Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return redirect()->route('projects.show', $project)
            ->with('success', __('Task deleted successfully.'));
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): RedirectResponse
    {
        $task->status = $request->validated('status');
        $task->save();

        return redirect()->route('my-tasks.index')
            ->with('success', __('Task status updated successfully.'));
    }

    private function taskForm(Project $project, ?Task $task = null): View
    {
        $assignees = User::activeStaff()->orderBy('name')->pluck('name', 'id')->all();

        return view('tasks.form', compact('project', 'task', 'assignees'));
    }
}
