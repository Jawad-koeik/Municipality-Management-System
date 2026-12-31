<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

/** Only the admin writes events, and Gate::before already lets the admin do everything. */
class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Event $event): bool
    {
        return Event::visibleTo($user)->whereKey($event->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Event $event): bool
    {
        return false;
    }

    public function delete(User $user, Event $event): bool
    {
        return false;
    }
}
