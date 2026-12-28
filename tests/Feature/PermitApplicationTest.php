<?php

namespace Tests\Feature;

use App\Models\Citizen;
use App\Models\Permit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PermitApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function createCitizenUser(): array
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::CITIZEN],
            ['name' => Role::LABELS[Role::CITIZEN]],
        );

        $user = User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $citizen = Citizen::create([
            'user_id' => $user->id,
            'national_id' => fake()->unique()->numerify('##########'),
            'address' => 'Beirut, Lebanon',
            'contact' => '70123456',
            'date_of_birth' => '1995-01-15',
        ]);

        return [$user, $citizen];
    }

    public function test_citizen_can_submit_permit_with_valid_document(): void
    {
        Storage::fake('local');
        [$user, $citizen] = $this->createCitizenUser();

        $file = UploadedFile::fake()->create('id-card.pdf', 200, 'application/pdf');

        $response = $this->actingAs($user)->post(route('permits.store'), [
            'type' => 'business',
            'documents' => [$file],
            'applicant_id' => 999999,
            'status' => 'approved',
        ]);

        $response->assertRedirect(route('permits.create'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('permits', [
            'type' => 'business',
            'applicant_id' => $citizen->id,
            'status' => 'submitted',
        ]);

        $permit = Permit::query()->firstOrFail();
        $this->assertSame(1, $permit->documents()->count());

        $document = $permit->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_application_without_document_is_refused(): void
    {
        Storage::fake('local');
        [$user] = $this->createCitizenUser();

        $response = $this->actingAs($user)->post(route('permits.store'), [
            'type' => 'business',
        ]);

        $response->assertSessionHasErrors('documents');
        $this->assertDatabaseCount('permits', 0);
    }

    public function test_application_with_invalid_file_type_is_refused(): void
    {
        Storage::fake('local');
        [$user] = $this->createCitizenUser();

        $file = UploadedFile::fake()->create('notes.txt', 100, 'text/plain');

        $response = $this->actingAs($user)->post(route('permits.store'), [
            'type' => 'business',
            'documents' => [$file],
        ]);

        $response->assertSessionHasErrors('documents.0');
        $this->assertDatabaseCount('permits', 0);
    }

    public function test_application_with_oversized_file_is_refused(): void
    {
        Storage::fake('local');
        [$user] = $this->createCitizenUser();

        $file = UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf');

        $response = $this->actingAs($user)->post(route('permits.store'), [
            'type' => 'business',
            'documents' => [$file],
        ]);

        $response->assertSessionHasErrors('documents.0');
        $this->assertDatabaseCount('permits', 0);
    }

    public function test_clerk_cannot_submit_a_permit_application(): void
    {
        Storage::fake('local');

        $role = Role::query()->firstOrCreate(
            ['slug' => Role::CLERK],
            ['name' => Role::LABELS[Role::CLERK]],
        );

        $clerk = User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $file = UploadedFile::fake()->create('id-card.pdf', 200, 'application/pdf');

        $response = $this->actingAs($clerk)->post(route('permits.store'), [
            'type' => 'business',
            'documents' => [$file],
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('permits', 0);
    }
}
