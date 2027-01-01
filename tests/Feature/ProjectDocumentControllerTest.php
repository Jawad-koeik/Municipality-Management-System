<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProjectDocumentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_planner_can_upload_and_version_project_documents_privately(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $planner = $this->user('planner');
        $project = Project::factory()->create();
        $otherProject = Project::factory()->create();
        $this->travelTo(now()->setDate(2027, 1, 15)->setTime(10, 30));

        $this->actingAs($planner)->withSession(['locale' => 'en'])
            ->post(route('projects.documents.store', $project), [
                'title' => 'Site plan',
                'document' => UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'),
                'documentable_id' => $otherProject->id,
                'uploaded_by' => $this->user('citizen')->id,
                'disk' => 'public',
                'version' => 99,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasNoErrors();

        $this->post(route('projects.documents.store', $project), [
            'title' => 'Site plan',
            'document' => UploadedFile::fake()->create('revised-plan.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('projects.show', $project))->assertSessionHasNoErrors();

        $first = $project->documents()->where('version', 1)->sole();
        $second = $project->documents()->where('version', 2)->sole();

        $this->assertDatabaseCount('documents', 2);
        $this->assertDatabaseHas('documents', [
            'id' => $first->id,
            'documentable_type' => 'project',
            'documentable_id' => $project->id,
            'uploaded_by' => $planner->id,
            'disk' => 'local',
            'title' => 'Site plan',
            'original_name' => 'plan.pdf',
            'version' => 1,
        ]);
        $this->assertDatabaseHas('documents', [
            'id' => $second->id,
            'documentable_type' => 'project',
            'documentable_id' => $project->id,
            'uploaded_by' => $planner->id,
            'disk' => 'local',
            'title' => 'Site plan',
            'original_name' => 'revised-plan.pdf',
            'version' => 2,
        ]);
        $this->assertStringStartsWith("documents/project/{$project->id}/", $first->path);
        $this->assertStringStartsWith("documents/project/{$project->id}/", $second->path);
        $this->assertNotSame($first->path, $second->path);
        $this->assertSame(0, $otherProject->documents()->count());
        Storage::disk('local')->assertExists([$first->path, $second->path]);
        Storage::disk('public')->assertDirectoryEmpty('/');

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSeeText('Site plan')
            ->assertSeeText('Version 1')
            ->assertSeeText('Version 2')
            ->assertSeeText($planner->name)
            ->assertSeeText('2027-01-15 10:30')
            ->assertSee(route('documents.download', $first), false)
            ->assertSee(route('documents.download', $second), false)
            ->assertSee(route('projects.documents.store', $project), false);

        $this->get(route('documents.download', $first))->assertOk()->assertDownload('plan.pdf');
        $this->get(route('documents.download', $second))->assertOk()->assertDownload('revised-plan.pdf');
    }

    public function test_versions_are_scoped_to_project_and_title(): void
    {
        Storage::fake('local');
        $planner = $this->user('planner');
        $firstProject = Project::factory()->create();
        $secondProject = Project::factory()->create();

        $this->actingAs($planner)->post(route('projects.documents.store', $firstProject), [
            'title' => 'Site plan',
            'document' => UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('projects.show', $firstProject));

        $this->post(route('projects.documents.store', $firstProject), [
            'title' => 'Different document',
            'document' => UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('projects.show', $firstProject));

        $this->post(route('projects.documents.store', $secondProject), [
            'title' => 'Site plan',
            'document' => UploadedFile::fake()->create('another-plan.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('projects.show', $secondProject));

        $this->assertSame([1, 1], $firstProject->documents()->pluck('version')->all());
        $this->assertSame(1, $secondProject->documents()->sole()->version);
    }

    #[TestWith(['site.jpg', 'image/jpeg'])]
    #[TestWith(['site.png', 'image/png'])]
    public function test_planner_can_upload_supported_image_at_size_limit(string $filename, string $mime): void
    {
        Storage::fake('local');
        $project = Project::factory()->create();

        $this->actingAs($this->user('planner'))->post(route('projects.documents.store', $project), [
            'title' => 'Site photo',
            'document' => UploadedFile::fake()->create($filename, 5120, $mime),
        ])->assertRedirect(route('projects.show', $project))->assertSessionHasNoErrors();

        $document = $project->documents()->sole();
        $this->assertSame($filename, $document->original_name);
        $this->assertSame($mime, $document->mime_type);
        Storage::disk('local')->assertExists($document->path);
    }

    #[TestWith(['notes.txt', 100, 'text/plain', 'Files must be PDF, JPG or PNG.'])]
    #[TestWith(['large.pdf', 5121, 'application/pdf', 'Each file must be 5 MB or smaller.'])]
    public function test_invalid_project_file_is_refused(string $filename, int $size, string $mime, string $message): void
    {
        Storage::fake('local');
        $project = Project::factory()->create();

        $this->actingAs($this->user('planner'))->withSession(['locale' => 'en'])
            ->from(route('projects.show', $project))
            ->post(route('projects.documents.store', $project), [
                'title' => 'Invalid document',
                'document' => UploadedFile::fake()->create($filename, $size, $mime),
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors(['document' => $message]);

        $this->assertDatabaseCount('documents', 0);
        Storage::disk('local')->assertDirectoryEmpty('/');
    }

    public function test_document_title_and_file_are_required(): void
    {
        Storage::fake('local');
        $project = Project::factory()->create();

        $this->actingAs($this->user('planner'))->post(route('projects.documents.store', $project), [])
            ->assertSessionHasErrors(['title', 'document']);

        $this->assertDatabaseCount('documents', 0);
        Storage::disk('local')->assertDirectoryEmpty('/');
    }

    public function test_document_title_cannot_exceed_150_characters(): void
    {
        Storage::fake('local');
        $project = Project::factory()->create();

        $this->actingAs($this->user('planner'))->post(route('projects.documents.store', $project), [
            'title' => str_repeat('x', 151),
            'document' => UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('title');

        $this->assertDatabaseCount('documents', 0);
        Storage::disk('local')->assertDirectoryEmpty('/');
    }

    #[TestWith(['citizen'])]
    #[TestWith(['clerk'])]
    #[TestWith(['finance'])]
    #[TestWith(['hr'])]
    public function test_user_without_project_access_cannot_upload_or_download(string $role): void
    {
        Storage::fake('local');
        $project = Project::factory()->create();
        $document = app(DocumentService::class)->store(
            UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'),
            $project,
            $this->user('planner'),
            'Site plan',
        );

        $this->actingAs($this->user($role))->post(route('projects.documents.store', $project), [
            'title' => 'Unauthorized upload',
            'document' => UploadedFile::fake()->create('forbidden.pdf', 100, 'application/pdf'),
        ])->assertForbidden();

        $this->get(route('documents.download', $document))->assertForbidden();

        $this->assertDatabaseCount('documents', 1);
        $this->assertSame([$document->path], Storage::disk('local')->allFiles());
    }

    public function test_former_planner_cannot_download_their_own_upload_after_losing_project_access(): void
    {
        Storage::fake('local');
        $planner = $this->user('planner');
        $project = Project::factory()->create();
        $document = app(DocumentService::class)->store(
            UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'),
            $project,
            $planner,
        );

        $planner->update(['role_id' => Role::where('slug', Role::CITIZEN)->value('id')]);

        $this->actingAs($planner->fresh())->get(route('documents.download', $document))->assertForbidden();
    }

    public function test_other_planner_and_admin_can_download_project_document(): void
    {
        Storage::fake('local');
        $project = Project::factory()->create();
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('projects.documents.store', $project), [
            'title' => 'Site plan',
            'document' => UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('projects.show', $project));

        $document = $project->documents()->sole();
        $this->assertSame($admin->id, $document->uploaded_by);
        $this->get(route('documents.download', $document))->assertOk()->assertDownload('plan.pdf');
        $this->actingAs($this->user('planner'))->get(route('documents.download', $document))
            ->assertOk()
            ->assertDownload('plan.pdf');
    }

    public function test_documents_of_removed_projects_cannot_be_downloaded(): void
    {
        Storage::fake('local');
        $planner = $this->user('planner');
        $project = Project::factory()->create();
        $document = app(DocumentService::class)->store(
            UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'),
            $project,
            $planner,
        );
        $project->delete();

        $this->actingAs($planner)->get(route('documents.download', $document))->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('documents.download', $document))->assertForbidden();
    }

    public function test_guest_cannot_download_project_document(): void
    {
        Storage::fake('local');
        $project = Project::factory()->create();
        $document = app(DocumentService::class)->store(
            UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'),
            $project,
            $this->user('planner'),
        );

        $this->get(route('documents.download', $document))->assertRedirect(route('login'));
    }

    private function user(string $account): User
    {
        return User::where('email', $account.'@mms.test')->firstOrFail();
    }
}
