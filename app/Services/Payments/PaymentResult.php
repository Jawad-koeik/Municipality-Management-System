<?php

namespace App\Services\Payments;

/**
 * The gateway's answer: approved with a receipt number, or declined with a reason.
 */
final readonly class PaymentResult
{
    private function __construct(
        public bool $approved,
        public ?string $receiptNumber,
        public ?string $reason,
    ) {}

    public static function approved(string $receiptNumber): self
    {
        return new self(true, $receiptNumber, null);
    }

    public static function declined(string $reason): self
    {
        return new self(false, null, $reason);
    }
}
