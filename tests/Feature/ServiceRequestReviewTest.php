<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceRequestReviewTest extends TestCase
{
    use RefreshDatabase;

    private function clerk(): User
    {
        $role = Role::firstOrCreate(['slug' => Role::CLERK], ['name' => 'Clerk']);

        return User::factory()->create(['role_id' => $role->id, 'status' => 'active']);
    }

    public function test_status_update_is_recorded_and_notified(): void
    {
        $clerk = $this->clerk();
        $serviceRequest = ServiceRequest::factory()->create();

        $this->actingAs($clerk)
            ->patch(route('requests.status', $serviceRequest), ['status' => 'in_review'])
            ->assertSessionHasNoErrors();

        $this->assertSame('in_review', $serviceRequest->fresh()->status);
        $this->assertDatabaseHas('status_histories', ['to_status' => 'in_review', 'changed_by' => $clerk->id]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $serviceRequest->citizen->user_id]);
        $this->assertCount(1, app(SmsSender::class)->sent);
    }

    public function test_rejection_needs_a_reason(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();
        $this->actingAs($this->clerk());

        $this->patch(route('requests.status', $serviceRequest), ['status' => 'rejected'])
            ->assertSessionHasErrors('note');

        $this->patch(route('requests.status', $serviceRequest), ['status' => 'rejected', 'note' => 'Missing ID'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Missing ID', $serviceRequest->fresh()->rejection_reason);
    }

    public function test_workflow_steps_cannot_be_skipped(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();

        $this->actingAs($this->clerk())
            ->patch(route('requests.status', $serviceRequest), ['status' => 'completed'])
            ->assertSessionHasErrors('status');
    }

    public function test_citizen_cannot_change_status(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();

        $this->actingAs($serviceRequest->citizen->user)
            ->patch(route('requests.status', $serviceRequest), ['status' => 'in_review'])
            ->assertForbidden();
    }

    public function test_clerk_can_search_by_citizen_name(): void
    {
        $match = ServiceRequest::factory()->create();
        $other = ServiceRequest::factory()->create();
        $match->citizen->user->update(['name' => 'Rami Searchable']);

        $this->actingAs($this->clerk())
            ->get(route('requests.index', ['search' => 'Searchable']))
            ->assertSee(route('requests.show', $match))
            ->assertDontSee(route('requests.show', $other));
    }

    public function test_citizen_gets_a_confirmation_after_submitting(): void
    {
        $user = ServiceRequest::factory()->create()->citizen->user;

        $this->actingAs($user)->post(route('requests.store'), [
            'type' => 'garbage',
            'description' => 'Not collected',
        ]);

        $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id]);
        $this->assertCount(1, app(SmsSender::class)->sent);
    }
}
