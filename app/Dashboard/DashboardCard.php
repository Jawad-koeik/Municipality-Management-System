<?php

namespace App\Dashboard;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * One number on the dashboard, with a link to the module's page.
 *
 * To add a card for your module, create ONE file in app/Dashboard/Cards. The dashboard
 * finds it by itself, so there is no list to edit. Copy PendingRequestsCard and change it:
 *
 *     class UnpaidBillsCard extends DashboardCard
 *     {
 *         public function isVisibleTo(User $user): bool
 *         {
 *             return $user->can('viewAny', Bill::class);
 *         }
 *
 *         public function title(): string
 *         {
 *             return __('Unpaid bills');
 *         }
 *
 *         public function count(User $user): int
 *         {
 *             return Bill::visibleTo($user)->where('status', 'unpaid')->count();
 *         }
 *
 *         public function url(): ?string
 *         {
 *             return $this->linkTo('payments.index');
 *         }
 *     }
 *
 * Always count citizen records with visibleTo($user), so citizens count only their own.
 * Add the Arabic title to lang/ar.json. Cards are shown in file name order.
 */
abstract class DashboardCard
{
    /** Who sees this card. Use the module's policy. Admins pass every policy. */
    abstract public function isVisibleTo(User $user): bool;

    abstract public function title(): string;

    abstract public function count(User $user): int;

    /** Where the card goes when clicked, or null for no link. */
    abstract public function url(): ?string;

    /**
     * Link to a named route, or null while that page does not exist yet.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function linkTo(string $route, array $parameters = []): ?string
    {
        return Route::has($route) ? route($route, $parameters) : null;
    }
}
