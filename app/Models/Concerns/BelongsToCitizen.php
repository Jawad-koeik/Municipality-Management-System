<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * For records owned by a citizen (requests, permits, payments, bills).
 *
 * BR-02: citizens only ever see their own records. Use the scope on every
 * listing query:  ServiceRequest::visibleTo($request->user())->latest()->paginate();
 * and the policy (ownedBy) on every single-record route.
 *
 * Models can override citizenForeignKey() when the column is not citizen_id
 * (e.g. permits.applicant_id).
 */
trait BelongsToCitizen
{
    public function citizenForeignKey(): string
    {
        return 'citizen_id';
    }

    /**
     * Citizens get only their own rows; staff get everything
     * (role checks for staff are done by the policy / role middleware).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isCitizen()) {
            return $query->where($this->getTable().'.'.$this->citizenForeignKey(), $user->citizen?->id ?? 0);
        }

        return $query;
    }

    public function isOwnedBy(User $user): bool
    {
        $citizenId = $user->citizen?->id;

        return $citizenId !== null && (int) $this->getAttribute($this->citizenForeignKey()) === (int) $citizenId;
    }

    /**
     * The user to notify when this record changes status (see HasStatusHistory).
     */
    public function statusRecipient(): ?User
    {
        $relation = $this->citizenForeignKey() === 'citizen_id' ? 'citizen' : 'applicant';

        return $this->{$relation}?->user;
    }
}
