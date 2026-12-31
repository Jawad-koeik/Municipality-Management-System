<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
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

    #[TestWith(['en', 'Please choose a valid status.'])]
    #[TestWith(['ar', 'الرجاء اختيار حالة صحيحة.'])]
    public function test_invalid_project_transition_is_rejected_without_changes(string $locale, string $message): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();

        $project = Project::factory()->create([
            'status' => 'planned',
        ]);

        $this->actingAs($planner)
            ->withSession(['locale' => $locale])
            ->post(route('projects.status', $project), [
                'status' => 'completed',
            ])
            ->assertSessionHasErrors(['status' => $message]);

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

    #[TestWith(['on_hold', 'en', 'A note is required when putting a project on hold or cancelling it.'])]
    #[TestWith(['cancelled', 'en', 'A note is required when putting a project on hold or cancelling it.'])]
    #[TestWith(['on_hold', 'ar', 'يجب إضافة ملاحظة عند إيقاف المشروع مؤقتاً أو إلغائه.'])]
    #[TestWith(['cancelled', 'ar', 'يجب إضافة ملاحظة عند إيقاف المشروع مؤقتاً أو إلغائه.'])]
    public function test_hold_and_cancel_require_a_translated_note(string $status, string $locale, string $message): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();
        $project = Project::factory()->create(['status' => 'in_progress']);

        $this->actingAs($planner)
            ->withSession(['locale' => $locale])
            ->post(route('projects.status', $project), ['status' => $status])
            ->assertSessionHasErrors(['note' => $message]);

        $this->assertSame('in_progress', $project->fresh()->status);
        $this->assertCount(1, $project->statusHistories()->get());
    }

    public function test_project_status_note_cannot_exceed_1000_characters(): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();
        $project = Project::factory()->create(['status' => 'in_progress']);

        $this->actingAs($planner)
            ->withSession(['locale' => 'ar'])
            ->post(route('projects.status', $project), [
                'status' => 'on_hold',
                'note' => str_repeat('م', 1001),
            ])
            ->assertSessionHasErrors(['note' => 'الملاحظة طويلة جداً.']);

        $this->assertSame('in_progress', $project->fresh()->status);
        $this->assertCount(1, $project->statusHistories()->get());
    }

    public function test_project_status_accepts_a_1000_character_note_and_records_it(): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();
        $project = Project::factory()->create(['status' => 'in_progress']);
        $note = str_repeat('م', 1000);

        $this->actingAs($planner)
            ->withSession(['locale' => 'ar'])
            ->post(route('projects.status', $project), [
                'status' => 'on_hold',
                'note' => $note,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'تم تحديث حالة المشروع بنجاح.');

        $this->assertSame('on_hold', $project->fresh()->status);
        $this->assertDatabaseHas('status_histories', [
            'subject_type' => 'project',
            'subject_id' => $project->id,
            'from_status' => 'in_progress',
            'to_status' => 'on_hold',
            'changed_by' => $planner->id,
            'note' => $note,
        ]);
    }

    public function test_citizen_cannot_change_project_status(): void
    {
        $citizen = User::where('email', 'citizen@mms.test')->firstOrFail();
        $project = Project::factory()->create(['status' => 'planned']);

        $this->actingAs($citizen)
            ->post(route('projects.status', $project), ['status' => 'in_progress'])
            ->assertForbidden();

        $this->assertSame('planned', $project->fresh()->status);
        $this->assertCount(1, $project->statusHistories()->get());
    }

    public function test_final_project_status_cannot_be_changed(): void
    {
        $planner = User::where('email', 'planner@mms.test')->firstOrFail();
        $project = Project::factory()->create(['status' => 'completed']);

        $this->actingAs($planner)
            ->withSession(['locale' => 'ar'])
            ->post(route('projects.status', $project), ['status' => 'in_progress'])
            ->assertSessionHasErrors(['status' => 'الرجاء اختيار حالة صحيحة.']);

        $this->assertSame('completed', $project->fresh()->status);
        $this->assertCount(1, $project->statusHistories()->get());
    }
}
