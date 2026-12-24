<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\MockPaymentGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MockPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $citizen;

    private PaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->citizen = User::where('email', 'citizen@mms.test')->firstOrFail();
        $this->gateway = app(PaymentGateway::class);
    }

    private function payment(): Payment
    {
        return new Payment([
            'citizen_id' => $this->citizen->citizen->id,
            'amount' => 150,
            'payment_type' => 'water',
            'method' => 'online_mock',
            'date' => '2026-12-26 10:00:00',
        ]);
    }

    private function savedPayment(): Payment
    {
        $payment = $this->payment();
        $payment->save();

        return $payment;
    }

    public function test_the_app_uses_the_mock_gateway(): void
    {
        $this->assertInstanceOf(MockPaymentGateway::class, $this->gateway);
    }

    public function test_approved_payment_gets_a_receipt_number_that_can_be_saved(): void
    {
        $payment = $this->savedPayment();

        $result = $this->gateway->charge($payment);

        $this->assertTrue($result->approved);
        $this->assertNull($result->reason);
        $this->assertSame(sprintf('MMS-REC-2026-%04d', $payment->id), $result->receiptNumber);

        $payment->transitionTo('paid', $this->citizen, null, ['receipt_number' => $result->receiptNumber]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
            'receipt_number' => $result->receiptNumber,
        ]);
    }

    public function test_declined_payment_gets_a_reason_and_no_receipt_number(): void
    {
        $payment = $this->savedPayment();

        $result = $this->gateway->charge($payment, MockPaymentGateway::DECLINE);

        $this->assertFalse($result->approved);
        $this->assertNull($result->receiptNumber);
        $this->assertNotEmpty($result->reason);

        $payment->transitionTo('failed', $this->citizen, $result->reason);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
            'receipt_number' => null,
        ]);
    }

    public function test_two_payments_never_get_the_same_receipt_number(): void
    {
        $first = $this->gateway->charge($this->savedPayment());
        $second = $this->gateway->charge($this->savedPayment());

        $this->assertNotSame($first->receiptNumber, $second->receiptNumber);
    }

    public function test_an_unsaved_payment_cannot_be_charged(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->gateway->charge($this->payment());
    }
}
