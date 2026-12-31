<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TaskPolicyTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([Role::ADMIN, 'active', true, true])]
    #[TestWith([Role::URBAN_PLANNER, 'active', true, true])]
    #[TestWith([Role::FINANCE_OFFICER, 'active', true, false])]
    #[TestWith([Role::HR_MANAGER, 'active', true, false])]
    #[TestWith([Role::CLERK, 'active', true, false])]
    #[TestWith([Role::CITIZEN, 'active', false, false])]
    #[TestWith([Role::CLERK, 'inactive', false, false])]
    #[TestWith([Role::URBAN_PLANNER, 'suspended', false, false])]
    public function test_task_permissions_respect_staff_role_status_and_assignment(string $role, string $status, bool $staff, bool $manager): void
    {
        $roleModel = Role::firstOrCreate(['slug' => $role], ['name' => Role::LABELS[$role]]);
        $user = User::factory()->create(['role_id' => $roleModel->id, 'status' => $status]);
        $ownTask = Task::factory()->for($user, 'assignee')->create();
        $otherTask = Task::factory()->create();
        $policy = new TaskPolicy;

        $this->assertSame($staff, $policy->viewAny($user));
        $this->assertSame($staff, $policy->view($user, $ownTask));
        $this->assertSame($manager, $policy->view($user, $otherTask));
        $this->assertSame($manager, $policy->create($user));
        $this->assertSame($manager, $policy->update($user, $ownTask));
        $this->assertSame($manager, $policy->delete($user, $otherTask));
        $this->assertSame($staff, $policy->updateStatus($user, $ownTask));
        $this->assertFalse($policy->updateStatus($user, $otherTask));
    }
}
