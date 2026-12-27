<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceRequestPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizen_can_submit_a_request_with_a_document(): void
    {
        Storage::fake('local'); // no real files are written
        $user = ServiceRequest::factory()->create()->citizen->user;

        $this->actingAs($user)->post(route('requests.store'), [
            'type' => 'birth',
            'description' => 'My new request',
            'documents' => [UploadedFile::fake()->create('id.pdf', 100, 'application/pdf')],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('requests', ['description' => 'My new request', 'citizen_id' => $user->citizen->id]);
        $this->assertDatabaseHas('documents', ['documentable_type' => 'request', 'uploaded_by' => $user->id]);
    }

    public function test_invalid_data_is_rejected(): void
    {
        $user = ServiceRequest::factory()->create()->citizen->user;

        $this->actingAs($user)
            ->post(route('requests.store'), ['type' => 'wrong'])
            ->assertSessionHasErrors(['type', 'description']);
    }

    public function test_citizen_sees_only_their_own_requests(): void
    {
        $mine = ServiceRequest::factory()->create(['description' => 'Mine only']);
        $other = ServiceRequest::factory()->create(['description' => 'Someone else']);
        $this->actingAs($mine->citizen->user);

        $this->get(route('requests.index'))
            ->assertOk()
            ->assertSee(route('requests.show', $mine))
            ->assertDontSee(route('requests.show', $other));
        $this->get(route('requests.show', $mine))->assertOk()->assertSee('Mine only');
        $this->get(route('requests.show', $other))->assertForbidden();
    }
}
