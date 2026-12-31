<?php

namespace App\Services;

use App\Models\Event;
use App\Notifications\EventPublished;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Keeps the in-app notifications of an event equal to its audience. Call sync() after
 * creating or editing an event, and remove() when it is deleted.
 */
class EventNotifier
{
    public function sync(Event $event): void
    {
        // People the event is no longer meant for must not keep its title on their dashboard.
        $this->sent($event)->whereNotIn('notifiable_id', $event->audience()->select('id'))->delete();

        $this->sent($event)->update(['data' => json_encode(EventPublished::dataFor($event))]);

        // Correcting an old event is not news.
        if ($event->date->isBefore(today())) {
            return;
        }

        $event->audience()
            ->where('status', 'active')
            ->when($event->created_by, fn (Builder $query, $id) => $query->whereKeyNot($id))
            ->whereNotIn('id', $this->sent($event)->pluck('notifiable_id'))
            ->chunkById(500, fn (Collection $users) => Notification::send($users, new EventPublished($event)));
    }

    public function remove(Event $event): void
    {
        $this->sent($event)->delete();
    }

    /** @return Builder<DatabaseNotification> */
    private function sent(Event $event): Builder
    {
        return DatabaseNotification::query()
            ->where('type', EventPublished::class)
            ->where('notifiable_type', 'user')
            ->where('data->subject_id', $event->getKey());
    }
}
