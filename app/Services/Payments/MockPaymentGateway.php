<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Payment;
use InvalidArgumentException;

/**
 * Mock payment gateway: no real money and no card data.
 *
 * It approves every payment. To test a declined payment, pass
 * MockPaymentGateway::DECLINE as the token, for example from a
 * "simulate a declined payment" checkbox on the payment page.
 *
 * How to use it (inject App\Contracts\PaymentGateway $gateway in the controller).
 * Save the payment as pending first, then, inside your DB transaction:
 *
 *     $token = $request->boolean('simulate_decline') ? MockPaymentGateway::DECLINE : null;
 *     $result = $gateway->charge($payment, $token);
 *
 *     if ($result->approved) {
 *         $payment->transitionTo('paid', $user, null, ['receipt_number' => $result->receiptNumber]);
 *         // then save the bill as paid
 *     } else {
 *         $payment->transitionTo('failed', $user, $result->reason);
 *         // the bill stays unpaid: show $result->reason and let the citizen try again
 *     }
 */
class MockPaymentGateway implements PaymentGateway
{
    /** Token that forces a decline. */
    public const DECLINE = 'decline';

    public function charge(Payment $payment, ?string $token = null): PaymentResult
    {
        if (! $payment->exists) {
            throw new InvalidArgumentException('Save the payment before charging it: the receipt number uses its id.');
        }

        if ($token === self::DECLINE) {
            return PaymentResult::declined(__('The payment was declined. Please try again.'));
        }

        return PaymentResult::approved($this->receiptNumber($payment));
    }

    /** For example MMS-REC-2026-0088. Unique because it contains the payment id. */
    private function receiptNumber(Payment $payment): string
    {
        return sprintf('MMS-REC-%d-%04d', $payment->date->year, $payment->id);
    }
}
