<?php

namespace Tests\Feature;

use App\Exceptions\InvalidStatusTransition;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\StatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ServiceRequestModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_request_is_pending_linked_and_logged(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();

        $this->assertSame('pending', $serviceRequest->status);
        $this->assertTrue($serviceRequest->citizen->requests->contains($serviceRequest));
        $this->assertSame('pending', $serviceRequest->statusHistories()->first()->to_status);
    }

    public function test_status_change_is_recorded_and_citizen_is_notified(): void
    {
        Notification::fake(); // catch notifications instead of sending them

        $role = Role::firstOrCreate(['slug' => Role::CLERK], ['name' => 'Clerk']);
        $clerk = User::factory()->create(['role_id' => $role->id, 'status' => 'active']);
        $serviceRequest = ServiceRequest::factory()->create();

        $serviceRequest->transitionTo('in_review', $clerk, 'Checking');

        $this->assertDatabaseHas('status_histories', [
            'subject_type' => 'request',
            'subject_id' => $serviceRequest->id,
            'from_status' => 'pending',
            'to_status' => 'in_review',
            'changed_by' => $clerk->id,
        ]);
        Notification::assertSentTo($serviceRequest->citizen->user, StatusChanged::class);
    }

    public function test_request_cannot_skip_to_completed(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();

        $this->expectException(InvalidStatusTransition::class);

        $serviceRequest->transitionTo('completed');
    }

    public function test_only_the_owner_can_view_a_request(): void
    {
        $mine = ServiceRequest::factory()->create();
        $other = ServiceRequest::factory()->create(); // belongs to another citizen

        $user = $mine->citizen->user;

        $this->assertTrue($user->can('view', $mine));
        $this->assertFalse($user->can('view', $other));
    }
}
