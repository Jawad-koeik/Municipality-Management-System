<?php

namespace App\Contracts;

/**
 * SMS gateway. The MVP uses App\Services\Sms\LogSmsSender (PC-04: mocked);
 * a real provider can be added later behind this same interface.
 */
interface SmsSender
{
    public function send(string $phone, string $message): void;
}
