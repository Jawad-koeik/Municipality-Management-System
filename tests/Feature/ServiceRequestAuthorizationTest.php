<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceRequestAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug]);

        return User::factory()->create(['role_id' => $role->id, 'status' => 'active']);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('requests.index'))->assertRedirect(route('login'));
    }

    public function test_other_staff_cannot_see_requests(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();

        foreach ([Role::HR_MANAGER, Role::FINANCE_OFFICER, Role::URBAN_PLANNER] as $slug) {
            $this->actingAs($this->userWithRole($slug));

            $this->get(route('requests.index'))->assertForbidden();
            $this->get(route('requests.show', $serviceRequest))->assertForbidden();
        }
    }

    public function test_admin_has_no_new_request_button(): void
    {
        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->get(route('requests.index'))
            ->assertOk()
            ->assertDontSee(route('requests.create'));
    }

    public function test_only_owner_and_clerk_can_download_a_document(): void
    {
        Storage::fake('local');
        $owner = ServiceRequest::factory()->create()->citizen->user;
        $stranger = ServiceRequest::factory()->create()->citizen->user;

        $this->actingAs($owner)->post(route('requests.store'), [
            'type' => 'birth',
            'description' => 'With a file',
            'documents' => [UploadedFile::fake()->create('id.pdf', 100, 'application/pdf')],
        ]);

        $url = route('documents.download', Document::firstOrFail());

        $this->get($url)->assertOk();
        $this->actingAs($this->userWithRole(Role::CLERK))->get($url)->assertOk();
        $this->actingAs($stranger)->get($url)->assertForbidden();
    }

    public function test_wrong_or_large_files_are_rejected(): void
    {
        Storage::fake('local');
        $user = ServiceRequest::factory()->create()->citizen->user;

        $this->actingAs($user)->post(route('requests.store'), [
            'type' => 'birth',
            'description' => 'Bad files',
            'documents' => [
                UploadedFile::fake()->create('program.exe', 10),
                UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
            ],
        ])->assertSessionHasErrors(['documents.0', 'documents.1']);

        $this->assertDatabaseMissing('requests', ['description' => 'Bad files']);
    }
}
