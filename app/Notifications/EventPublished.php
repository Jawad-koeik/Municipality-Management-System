<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Tells the target audience about an event, inside the site only (no mail or SMS).
 * Send it through App\Services\EventNotifier, which also corrects it after an edit.
 */
class EventPublished extends Notification
{
    use Queueable;

    public function __construct(public Event $event) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return self::dataFor($this->event);
    }

    /** @return array<string, mixed> */
    public static function dataFor(Event $event): array
    {
        return [
            'subject_type' => $event->getMorphClass(),
            'subject_id' => $event->getKey(),
            'title' => $event->title,
        ];
    }

    /**
     * The sentence for a saved notification, in the language of the person reading it.
     *
     * @param  array<string, mixed>  $data
     */
    public static function textFor(array $data): string
    {
        return __('New event: :title', ['title' => $data['title'] ?? '']);
    }
}
