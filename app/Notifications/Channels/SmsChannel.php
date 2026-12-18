<?php

namespace App\Notifications\Channels;

use App\Contracts\SmsSender;
use Illuminate\Notifications\Notification;

/**
 * Notification channel for SMS. A notification opts in by returning
 * SmsChannel::class from via() and defining toSms($notifiable): string.
 */
class SmsChannel
{
    public function __construct(private SmsSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $phone = $notifiable->routeNotificationFor('sms', $notification);

        if (! $phone || ! method_exists($notification, 'toSms')) {
            return;
        }

        $this->sender->send($phone, $notification->toSms($notifiable));
    }
}
