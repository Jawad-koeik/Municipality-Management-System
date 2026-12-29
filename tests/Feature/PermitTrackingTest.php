<?php

namespace Tests\Feature;

use App\Models\Citizen;
use App\Models\Permit;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PermitTrackingTest extends TestCase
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

    private function createClerkUser(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::CLERK],
            ['name' => Role::LABELS[Role::CLERK]],
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }

    public function test_citizen_sees_only_their_own_permits_on_index(): void
    {
        [$userA, $citizenA] = $this->createCitizenUser();
        [, $citizenB] = $this->createCitizenUser();

        $permitA = Permit::factory()->forCitizen($citizenA)->create([
            'type' => 'business',
            'status' => 'approved',
            'issue_date' => '2026-12-28',
            'expiry_date' => '2027-12-28',
        ]);

        $permitB = Permit::factory()->forCitizen($citizenB)->create([
            'type' => 'event',
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($userA)->get(route('permits.index'));

        $response->assertOk();
        $response->assertSee(__('Business Permit'));
        $response->assertSee('2026-12-28');
        $response->assertSee('2027-12-28');
        $response->assertDontSee(__('Event Permit'));
        $response->assertViewHas('permits', function ($permits) use ($permitA, $permitB): bool {
            $ids = $permits->getCollection()->pluck('id')->all();

            return in_array($permitA->id, $ids, true)
                && ! in_array($permitB->id, $ids, true);
        });
    }

    public function test_citizen_can_view_own_permit_and_download_its_document(): void
    {
        Storage::fake(DocumentService::DISK);
        [$userA, $citizenA] = $this->createCitizenUser();

        $permit = Permit::factory()->forCitizen($citizenA)->create([
            'type' => 'construction',
        ]);

        $file = UploadedFile::fake()->create('blueprint.pdf', 150, 'application/pdf');
        $document = app(DocumentService::class)->store($file, $permit, $userA);

        $showResponse = $this->actingAs($userA)->get(route('permits.show', $permit));

        $showResponse->assertOk();
        $showResponse->assertSee('blueprint.pdf');
        $showResponse->assertSee(route('documents.download', $document), false);

        $downloadResponse = $this->actingAs($userA)->get(route('documents.download', $document));

        $downloadResponse->assertOk();
        $downloadResponse->assertDownload('blueprint.pdf');
    }

    public function test_rejected_permit_displays_rejection_reason(): void
    {
        [$userA, $citizenA] = $this->createCitizenUser();
        $clerk = $this->createClerkUser();

        $permit = Permit::factory()->forCitizen($citizenA)->create([
            'type' => 'vehicle',
        ]);

        $permit->transitionTo('rejected', $clerk, 'Missing property deed.', [
            'rejection_reason' => 'Missing property deed.',
        ]);

        $response = $this->actingAs($userA)->get(route('permits.show', $permit));

        $response->assertOk();
        $response->assertSee(__('Rejected'));
        $response->assertSee('Missing property deed.');
    }

    public function test_citizen_b_cannot_view_citizen_a_permit_or_download_its_document(): void
    {
        Storage::fake(DocumentService::DISK);
        [$userA, $citizenA] = $this->createCitizenUser();
        [$userB] = $this->createCitizenUser();

        $permitA = Permit::factory()->forCitizen($citizenA)->create([
            'type' => 'business',
        ]);

        $file = UploadedFile::fake()->create('secret-id.pdf', 120, 'application/pdf');
        $documentA = app(DocumentService::class)->store($file, $permitA, $userA);

        $this->actingAs($userB)
            ->get(route('permits.show', $permitA))
            ->assertForbidden();

        $this->actingAs($userB)
            ->get(route('documents.download', $documentA))
            ->assertForbidden();
    }

    public function test_citizen_with_no_permits_sees_empty_state(): void
    {
        [$user] = $this->createCitizenUser();

        $this->actingAs($user)
            ->get(route('permits.index'))
            ->assertOk()
            ->assertSee(__('No permits yet.'));
    }
}
