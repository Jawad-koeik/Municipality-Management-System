<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_planner_creates_project_and_assigns_task_to_staff(): void
    {
        $planner = $this->userWithRole(Role::URBAN_PLANNER);
        $staff = $this->userWithRole(Role::CLERK);
        $department = Department::create(['name' => 'Engineering']);

        $this->actingAs($planner)->post(route('projects.store'), [
            'name' => 'Public park',
            'department_id' => $department->id,
            'budget' => 50000,
            'start_date' => '2027-01-01',
        ])->assertRedirect();

        $project = Project::where('name', 'Public park')->firstOrFail();

        $this->post(route('projects.tasks.store', $project), [
            'title' => 'Survey the site',
            'assignee_id' => $staff->id,
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => 'done',
            'project_id' => 999999,
        ])->assertRedirect(route('projects.show', $project));

        $task = $project->tasks()->sole();
        $this->assertSame('Survey the site', $task->title);
        $this->assertSame($staff->id, $task->assignee_id);
        $this->assertSame('todo', $task->status);
        $this->assertSame('2027-01-02', $task->start_date->format('Y-m-d'));
        $this->assertSame('2027-01-15', $task->end_date->format('Y-m-d'));
    }

    public function test_assignment_form_lists_only_active_staff(): void
    {
        $planner = $this->userWithRole(Role::URBAN_PLANNER);
        $active = $this->userWithRole(Role::CLERK);
        $citizen = $this->userWithRole(Role::CITIZEN);
        $inactive = $this->userWithRole(Role::CLERK, 'inactive');
        $suspended = $this->userWithRole(Role::HR_MANAGER, 'suspended');
        $task = Task::factory()->create();

        $this->actingAs($planner)->get(route('projects.tasks.create', $task->project))
            ->assertOk()
            ->assertSeeText($active->name)
            ->assertDontSeeText($citizen->name)
            ->assertDontSeeText($inactive->name)
            ->assertDontSeeText($suspended->name);

        $this->get(route('projects.tasks.edit', [$task->project, $task]))
            ->assertOk()
            ->assertSeeText($active->name)
            ->assertDontSeeText($citizen->name)
            ->assertDontSeeText($inactive->name)
            ->assertDontSeeText($suspended->name);
    }

    #[TestWith([Role::CITIZEN, 'active'])]
    #[TestWith([Role::CLERK, 'inactive'])]
    #[TestWith([Role::HR_MANAGER, 'suspended'])]
    public function test_planner_cannot_assign_task_to_ineligible_user(string $role, string $status): void
    {
        $planner = $this->userWithRole(Role::URBAN_PLANNER);
        $ineligible = $this->userWithRole($role, $status);
        $task = Task::factory()->create();
        $payload = ['title' => 'New task', 'assignee_id' => $ineligible->id];

        $this->actingAs($planner)->withSession(['locale' => 'en'])
            ->post(route('projects.tasks.store', $task->project), $payload)
            ->assertSessionHasErrors(['assignee_id' => 'Please select an active staff member.']);

        $this->put(route('projects.tasks.update', [$task->project, $task]), $payload)
            ->assertSessionHasErrors(['assignee_id' => 'Please select an active staff member.']);

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'assignee_id' => $task->assignee_id, 'title' => $task->title]);
    }

    public function test_planner_can_edit_and_remove_a_task_without_changing_its_status(): void
    {
        $planner = $this->userWithRole(Role::URBAN_PLANNER);
        $newAssignee = $this->userWithRole(Role::FINANCE_OFFICER);
        $task = Task::factory()->create(['status' => 'review']);

        $this->actingAs($planner)->put(route('projects.tasks.update', [$task->project, $task]), [
            'title' => 'Updated survey',
            'assignee_id' => $newAssignee->id,
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-20',
            'status' => 'done',
            'project_id' => 999999,
        ])->assertRedirect(route('projects.show', $task->project));

        $updated = $task->fresh();
        $this->assertSame('Updated survey', $updated->title);
        $this->assertSame($newAssignee->id, $updated->assignee_id);
        $this->assertSame($task->project_id, $updated->project_id);
        $this->assertSame('review', $updated->status);
        $this->assertSame('2027-02-01', $updated->start_date->format('Y-m-d'));
        $this->assertSame('2027-02-20', $updated->end_date->format('Y-m-d'));

        $this->delete(route('projects.tasks.destroy', [$task->project, $task]))
            ->assertRedirect(route('projects.show', $task->project));

        $this->assertSoftDeleted($task);
    }

    public function test_a_task_cannot_be_managed_under_another_project(): void
    {
        $planner = $this->userWithRole(Role::URBAN_PLANNER);
        $task = Task::factory()->create();
        $otherProject = Project::factory()->create();

        $this->actingAs($planner)->get(route('projects.tasks.edit', [$otherProject, $task]))->assertNotFound();
        $this->put(route('projects.tasks.update', [$otherProject, $task]), [
            'title' => 'Changed',
            'assignee_id' => $task->assignee_id,
        ])->assertNotFound();
        $this->delete(route('projects.tasks.destroy', [$otherProject, $task]))->assertNotFound();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title, 'deleted_at' => null]);
    }

    #[TestWith([Role::ADMIN])]
    #[TestWith([Role::URBAN_PLANNER])]
    #[TestWith([Role::FINANCE_OFFICER])]
    #[TestWith([Role::HR_MANAGER])]
    #[TestWith([Role::CLERK])]
    public function test_every_staff_role_sees_only_its_own_tasks(string $role): void
    {
        $staff = $this->userWithRole($role);
        $task = Task::factory()->for($staff, 'assignee')->create(['title' => 'My own task']);
        Task::factory()->create(['title' => 'Other staff secret task']);

        $this->actingAs($staff)->withSession(['locale' => 'en'])
            ->get(route('my-tasks.index'))
            ->assertOk()
            ->assertSeeText('My Tasks')
            ->assertSee(route('my-tasks.index'))
            ->assertSeeText($task->title)
            ->assertSeeText($task->project->name)
            ->assertDontSeeText('Other staff secret task');
    }

    #[TestWith(['in_progress'])]
    #[TestWith(['review'])]
    #[TestWith(['done'])]
    #[TestWith(['todo'])]
    public function test_assigned_staff_can_change_only_the_status(string $status): void
    {
        $staff = $this->userWithRole(Role::CLERK);
        $task = Task::factory()->for($staff, 'assignee')->create([
            'status' => 'review',
            'start_date' => '2027-03-01',
            'end_date' => '2027-03-10',
        ]);

        $this->actingAs($staff)->patch(route('my-tasks.status', $task), [
            'status' => $status,
            'title' => 'Unauthorized title',
            'assignee_id' => 999999,
            'project_id' => 999999,
            'start_date' => '2030-01-01',
            'end_date' => '2030-02-01',
        ])->assertRedirect(route('my-tasks.index'));

        $updated = $task->fresh();
        $this->assertSame($status, $updated->status);
        $this->assertSame($task->title, $updated->title);
        $this->assertSame($staff->id, $updated->assignee_id);
        $this->assertSame($task->project_id, $updated->project_id);
        $this->assertSame('2027-03-01', $updated->start_date->format('Y-m-d'));
        $this->assertSame('2027-03-10', $updated->end_date->format('Y-m-d'));
    }

    #[TestWith([Role::CLERK])]
    #[TestWith([Role::ADMIN])]
    public function test_staff_cannot_update_another_staff_members_task_status(string $role): void
    {
        $staff = $this->userWithRole($role);
        $task = Task::factory()->create();

        $this->actingAs($staff)->patch(route('my-tasks.status', $task), ['status' => 'done'])
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'todo']);
    }

    public function test_non_planner_staff_cannot_manage_even_their_own_tasks(): void
    {
        $staff = $this->userWithRole(Role::CLERK);
        $task = Task::factory()->for($staff, 'assignee')->create();
        $payload = ['title' => 'Unauthorized task', 'assignee_id' => $staff->id];

        $this->actingAs($staff)->get(route('projects.tasks.create', $task->project))->assertForbidden();
        $this->post(route('projects.tasks.store', $task->project), $payload)->assertForbidden();
        $this->get(route('projects.tasks.edit', [$task->project, $task]))->assertForbidden();
        $this->put(route('projects.tasks.update', [$task->project, $task]), $payload)->assertForbidden();
        $this->delete(route('projects.tasks.destroy', [$task->project, $task]))->assertForbidden();

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title, 'deleted_at' => null]);
    }

    public function test_citizen_cannot_access_my_tasks(): void
    {
        $citizen = $this->userWithRole(Role::CITIZEN);
        $task = Task::factory()->create();

        $this->actingAs($citizen)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('my-tasks.index'));
        $this->get(route('my-tasks.index'))->assertForbidden();
        $this->patch(route('my-tasks.status', $task), ['status' => 'done'])->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'todo']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $task = Task::factory()->create();

        $this->get(route('my-tasks.index'))->assertRedirect(route('login'));
        $this->patch(route('my-tasks.status', $task), ['status' => 'done'])->assertRedirect(route('login'));
    }

    public function test_invalid_task_status_is_rejected_with_translated_message(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($task->assignee)->withSession(['locale' => 'ar'])
            ->patch(route('my-tasks.status', $task), ['status' => 'invalid'])
            ->assertSessionHasErrors(['status' => __('Please choose a valid status.', [], 'ar')]);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'todo']);
    }

    public function test_task_requires_title_and_assignee_and_valid_dates(): void
    {
        $planner = $this->userWithRole(Role::URBAN_PLANNER);
        $task = Task::factory()->create();

        $this->actingAs($planner)->post(route('projects.tasks.store', $task->project), [])
            ->assertSessionHasErrors(['title', 'assignee_id']);

        $this->post(route('projects.tasks.store', $task->project), [
            'title' => str_repeat('a', 151),
            'assignee_id' => $task->assignee_id,
            'start_date' => '2027-04-10',
            'end_date' => '2027-04-01',
        ])->assertSessionHasErrors(['title', 'end_date']);

        $this->assertDatabaseCount('tasks', 1);
    }

    public function test_partial_date_update_cannot_move_end_before_existing_start(): void
    {
        $planner = $this->userWithRole(Role::URBAN_PLANNER);
        $task = Task::factory()->create(['start_date' => '2027-04-10', 'end_date' => '2027-04-20']);

        $this->actingAs($planner)->put(route('projects.tasks.update', [$task->project, $task]), [
            'title' => $task->title,
            'assignee_id' => $task->assignee_id,
            'end_date' => '2027-04-01',
        ])->assertSessionHasErrors('end_date');

        $this->assertSame('2027-04-20', $task->fresh()->end_date->format('Y-m-d'));
    }

    public function test_project_progress_changes_when_a_task_is_done_and_excludes_removed_tasks(): void
    {
        $planner = $this->userWithRole(Role::URBAN_PLANNER);
        $task = Task::factory()->create();
        $project = $task->project;
        Task::factory()->for($project)->create();
        Task::factory()->for($project)->create(['status' => 'done'])->delete();

        $this->actingAs($planner)->withSession(['locale' => 'en'])
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSeeText('0 of 2 tasks done');

        $this->actingAs($task->assignee)->patch(route('my-tasks.status', $task), ['status' => 'done'])
            ->assertRedirect(route('my-tasks.index'));

        $this->actingAs($planner)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSeeText('1 of 2 tasks done');
    }

    public function test_tasks_from_removed_projects_are_not_accessible(): void
    {
        $task = Task::factory()->create(['title' => 'Removed project task']);
        $task->project->delete();

        $this->actingAs($task->assignee)->get(route('my-tasks.index'))
            ->assertOk()
            ->assertDontSeeText($task->title);

        $this->patch(route('my-tasks.status', $task), ['status' => 'done'])->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'todo']);
    }

    private function userWithRole(string $role, string $status = 'active'): User
    {
        $roleModel = Role::firstOrCreate(['slug' => $role], ['name' => Role::LABELS[$role]]);

        return User::factory()->create(['role_id' => $roleModel->id, 'status' => $status]);
    }
}
