<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_urban_planner_can_create_project(): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();

        $department = Department::firstOrFail();

        $this->actingAs($planner)
            ->post(route('projects.store'), [
                'name' => 'New Public Park',
                'department_id' => $department->id,
                'budget' => 50000,
                'start_date' => '2027-01-01',
                'end_date' => '2027-06-01',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projects', [
            'name' => 'New Public Park',
            'department_id' => $department->id,
            'budget' => 50000,
        ]);
    }

    public function test_urban_planner_can_edit_project(): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();

        $project = Project::factory()->create();

        $department = Department::firstOrFail();

        $this->actingAs($planner)
            ->put(route('projects.update', $project), [
                'name' => 'Updated Public Park',
                'department_id' => $department->id,
                'budget' => 75000,
                'start_date' => '2027-02-01',
                'end_date' => '2027-08-01',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated Public Park',
            'budget' => 75000,
        ]);
    }

    public function test_project_with_end_date_before_start_date_is_rejected(): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();

        $department = Department::firstOrFail();

        $this->actingAs($planner)
            ->post(route('projects.store'), [
                'name' => 'Invalid Project',
                'department_id' => $department->id,
                'budget' => 50000,
                'start_date' => '2027-06-01',
                'end_date' => '2027-01-01',
            ])
            ->assertSessionHasErrors('end_date');

        $this->assertDatabaseMissing('projects', [
            'name' => 'Invalid Project',
        ]);
    }

    public function test_clerk_hr_manager_and_citizen_cannot_view_projects(): void
    {
        $emails = [
            'clerk@mms.test',
            'hr@mms.test',
            'citizen@mms.test',
        ];

        foreach ($emails as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get(route('projects.index'))
                ->assertForbidden();
        }
    }

    public function test_urban_planner_can_transition_project_and_history_is_saved(): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();

        $project = Project::factory()->create([
            'status' => 'planned',
        ]);

        $this->actingAs($planner)
            ->post(route('projects.status', $project), [
                'status' => 'in_progress',
            ])
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'in_progress',
        ]);

        $this->assertDatabaseHas('status_histories', [
            'subject_type' => 'project',
            'subject_id' => $project->id,
            'from_status' => 'planned',
            'to_status' => 'in_progress',
            'changed_by' => $planner->id,
        ]);
    }

    public function test_invalid_project_transition_is_rejected_without_changes(): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();

        $project = Project::factory()->create([
            'status' => 'planned',
        ]);

        $this->actingAs($planner)
            ->post(route('projects.status', $project), [
                'status' => 'completed',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'planned',
        ]);

        $this->assertDatabaseMissing('status_histories', [
            'subject_type' => 'project',
            'subject_id' => $project->id,
            'from_status' => 'planned',
            'to_status' => 'completed',
        ]);
    }
}
