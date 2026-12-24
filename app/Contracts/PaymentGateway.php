<?php

namespace App\Contracts;

use App\Models\Payment;
use App\Services\Payments\PaymentResult;

/**
 * Payment gateway. The MVP uses App\Services\Payments\MockPaymentGateway
 * (PC-04: mocked); a real provider can be added later behind this same interface.
 */
interface PaymentGateway
{
    /**
     * Try to collect a saved payment. The gateway only answers: the caller
     * saves the new payment status, the receipt number and the bill.
     *
     * @param  string|null  $token  what the payment page got from the provider, never card data
     */
    public function charge(Payment $payment, ?string $token = null): PaymentResult;
}
