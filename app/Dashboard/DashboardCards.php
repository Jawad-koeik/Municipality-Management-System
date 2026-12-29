<?php

namespace App\Dashboard;

use App\Models\User;

/** Finds the cards in app/Dashboard/Cards. See DashboardCard for how to add one. */
class DashboardCards
{
    /** @return array<int, DashboardCard> */
    public function all(): array
    {
        return array_map(
            fn (string $file) => app(__NAMESPACE__.'\\Cards\\'.basename($file, '.php')),
            glob(__DIR__.'/Cards/*.php') ?: [],
        );
    }

    /** @return array<int, DashboardCard> */
    public function visibleTo(User $user): array
    {
        return array_values(array_filter($this->all(), fn (DashboardCard $card) => $card->isVisibleTo($user)));
    }
}
