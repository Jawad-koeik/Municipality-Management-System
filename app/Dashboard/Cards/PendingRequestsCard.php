<?php

namespace App\Dashboard\Cards;

use App\Dashboard\DashboardCard;
use App\Models\ServiceRequest;
use App\Models\User;

/** Clerks and admins count every pending request. Citizens count only their own. */
class PendingRequestsCard extends DashboardCard
{
    public function isVisibleTo(User $user): bool
    {
        return $user->can('viewAny', ServiceRequest::class);
    }

    public function title(): string
    {
        return __('Pending service requests');
    }

    public function count(User $user): int
    {
        return ServiceRequest::visibleTo($user)->where('status', 'pending')->count();
    }

    public function url(): ?string
    {
        return $this->linkTo('requests.index', ['status' => 'pending']);
    }
}
