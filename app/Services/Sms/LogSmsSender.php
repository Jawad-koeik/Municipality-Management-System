<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/**
 * Mock SMS gateway: writes the message to the log instead of sending it.
 */
class LogSmsSender implements SmsSender
{
    /** @var array<int, array{phone: string, message: string}> messages sent in this process (handy in tests) */
    public array $sent = [];

    public function send(string $phone, string $message): void
    {
        $this->sent[] = ['phone' => $phone, 'message' => $message];

        Log::info('[mock-sms] '.$phone.': '.$message);
    }
}
