<?php

namespace Tests\Feature\Finance;

use App\Models\Bill;
use App\Models\Citizen;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('_', ' ', $slug))]);

        return User::factory()->create(['role_id' => $role->id, 'status' => 'active']);
    }

    private function citizenUser(?string $name = null): array
    {
        $user = $this->userWithRole('citizen');
        if ($name) {
            $user->forceFill(['name' => $name])->save();
        }
        $citizen = Citizen::factory()->create(['user_id' => $user->id]);

        return [$user, $citizen];
    }

    public function test_approved_payment_marks_bill_and_payment_paid(): void
    {
        [$user, $citizen] = $this->citizenUser();
        $bill = Bill::factory()->create([
            'citizen_id' => $citizen->id,
            'amount' => 100,
            'bill_type' => 'water',
            'status' => 'unpaid',
        ]);

        $response = $this->actingAs($user)->post(route('payments.pay', $bill));

        $response->assertRedirect(route('payments.index'));
        $response->assertSessionHas('status');

        $this->assertSame('paid', $bill->fresh()->status);

        $payment = Payment::where('bill_id', $bill->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->receipt_number);
        $this->assertSame('100.00', $payment->amount);
    }

    public function test_declined_payment_keeps_bill_unpaid_and_lets_citizen_retry(): void
    {
        [$user, $citizen] = $this->citizenUser();
        $bill = Bill::factory()->create([
            'citizen_id' => $citizen->id,
            'amount' => 200,
            'bill_type' => 'electricity',
            'status' => 'unpaid',
        ]);

        // First attempt: decline
        $this->actingAs($user)
            ->post(route('payments.pay', $bill), ['simulate_decline' => 1])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $bill->fresh()->status);
        $failed = Payment::where('bill_id', $bill->id)->latest('id')->first();
        $this->assertSame('failed', $failed->status);

        // Retry: approve
        $this->actingAs($user)
            ->post(route('payments.pay', $bill))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('status');

        $this->assertSame('paid', $bill->fresh()->status);
    }

    public function test_citizen_cannot_pay_another_citizens_bill(): void
    {
        [$userA, $citizenA] = $this->citizenUser();
        [$userB, $citizenB] = $this->citizenUser();

        $billB = Bill::factory()->create([
            'citizen_id' => $citizenB->id,
            'status' => 'unpaid',
        ]);

        $this->actingAs($userA)
            ->post(route('payments.pay', $billB))
            ->assertForbidden();

        $this->assertSame('unpaid', $billB->fresh()->status);
    }

    public function test_paying_twice_creates_only_one_paid_payment(): void
    {
        [$user, $citizen] = $this->citizenUser();
        $bill = Bill::factory()->create([
            'citizen_id' => $citizen->id,
            'amount' => 50,
            'status' => 'unpaid',
        ]);

        $this->actingAs($user)->post(route('payments.pay', $bill));
        // Second attempt
        $this->actingAs($user)->post(route('payments.pay', $bill))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $paidCount = Payment::where('bill_id', $bill->id)->where('status', 'paid')->count();
        $this->assertSame(1, $paidCount);
        $this->assertSame('paid', $bill->fresh()->status);
    }
}
