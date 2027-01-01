<?php

namespace Tests\Feature\Finance;

use App\Models\Bill;
use App\Models\Citizen;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillManagementTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleName],
            ['name' => ucfirst(str_replace('_', ' ', $roleName))]
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }

    public function test_finance_officer_can_create_a_bill(): void
    {
        $officer = $this->userWithRole('finance_officer');
        $citizen = Citizen::factory()->create();

        $response = $this->actingAs($officer)->post(route('finance.bills.store'), [
            'citizen_id' => $citizen->id,
            'bill_type' => 'water',
            'amount' => 150,
            'due_date' => now()->addDays(30)->toDateString(),
        ]);

        $response->assertRedirect(route('finance.bills.index'));

        $this->assertDatabaseHas('bills', [
            'citizen_id' => $citizen->id,
            'bill_type' => 'water',
            'amount' => 150,
            'status' => 'unpaid',
            'issued_by' => $officer->id,
        ]);
    }

    public function test_zero_or_negative_amount_is_refused(): void
    {
        $officer = $this->userWithRole('finance_officer');
        $citizen = Citizen::factory()->create();

        foreach ([0, -5] as $badAmount) {
            $response = $this->actingAs($officer)->post(route('finance.bills.store'), [
                'citizen_id' => $citizen->id,
                'bill_type' => 'water',
                'amount' => $badAmount,
                'due_date' => now()->addDays(30)->toDateString(),
            ]);

            $response->assertSessionHasErrors('amount');
        }
    }

    public function test_clerk_and_citizen_get_403_when_creating_bills(): void
    {
        $citizen = Citizen::factory()->create();
        $payload = [
            'citizen_id' => $citizen->id,
            'bill_type' => 'water',
            'amount' => 100,
            'due_date' => now()->addDays(30)->toDateString(),
        ];

        $clerk = $this->userWithRole('clerk');
        $this->actingAs($clerk)->post(route('finance.bills.store'), $payload)->assertForbidden();

        $citizenUser = $this->userWithRole('citizen');
        $this->actingAs($citizenUser)->post(route('finance.bills.store'), $payload)->assertForbidden();
    }

    public function test_citizen_can_only_view_their_own_bill(): void
    {
        $role = Role::firstOrCreate(['slug' => 'citizen'], ['name' => 'Citizen']);
        $userA = User::factory()->create(['role_id' => $role->id, 'status' => 'active', 'name' => 'Alice Own']);
        $userB = User::factory()->create(['role_id' => $role->id, 'status' => 'active', 'name' => 'Bob Other']);

        $citizenA = Citizen::factory()->create(['user_id' => $userA->id]);
        $citizenB = Citizen::factory()->create(['user_id' => $userB->id]);

        $billA = Bill::factory()->create(['citizen_id' => $citizenA->id]);
        $billB = Bill::factory()->create(['citizen_id' => $citizenB->id]);

        $this->actingAs($userA)->get(route('finance.bills.index'))
            ->assertOk()
            ->assertSee('Alice Own')
            ->assertDontSee('Bob Other');

        $this->actingAs($userA)->get(route('finance.bills.edit', $billB))
            ->assertForbidden();
    }

    public function test_paid_or_cancelled_bill_cannot_be_edited(): void
    {
        $officer = $this->userWithRole('finance_officer');
        $paid = Bill::factory()->paid()->create();
        $cancelled = Bill::factory()->cancelled()->create();

        $this->actingAs($officer)->get(route('finance.bills.edit', $paid))->assertForbidden();
        $this->actingAs($officer)->get(route('finance.bills.edit', $cancelled))->assertForbidden();
    }

    public function test_finance_officer_can_cancel_an_unpaid_bill(): void
    {
        $officer = $this->userWithRole('finance_officer');
        $bill = Bill::factory()->create();

        $this->actingAs($officer)
            ->patch(route('finance.bills.cancel', $bill))
            ->assertRedirect(route('finance.bills.index'));

        $this->assertDatabaseHas('bills', [
            'id' => $bill->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_status_cannot_be_mass_assigned(): void
    {
        $bill = Bill::create([
            'citizen_id' => Citizen::factory()->create()->id,
            'bill_type' => 'water',
            'amount' => 100,
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => 'paid', // should be ignored
        ]);

        $this->assertSame('unpaid', $bill->fresh()->status);
    }
}
