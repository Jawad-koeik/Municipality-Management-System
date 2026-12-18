<?php

namespace App\Models\Concerns;

use App\Exceptions\InvalidStatusTransition;
use App\Models\StatusHistory;
use App\Models\User;
use App\Notifications\StatusChanged;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

/**
 * Status workflow + audit trail (TDD 7.2, BR-04).
 *
 * The model defines its allowed moves:
 *
 *     public const STATUS_TRANSITIONS = [
 *         'pending' => ['in_review', 'rejected'],
 *         ...
 *     ];
 *
 * Then modules change status ONLY through:
 *
 *     $request->transitionTo('approved', $request->user(), 'optional note');
 *
 * which checks the move, saves it, writes a status_histories row with the
 * actor, and notifies the owner (if the model has statusRecipient()).
 * Never set ->status directly in controllers.
 */
trait HasStatusHistory
{
    public static function bootHasStatusHistory(): void
    {
        static::created(function ($model) {
            $model->statusHistories()->create([
                'from_status' => null,
                'to_status' => $model->status ?? $model->fresh()->status,
                'changed_by' => auth()->id(),
            ]);
        });
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'subject')->latest('id');
    }

    public function canTransitionTo(string $to): bool
    {
        return in_array($to, static::STATUS_TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * @param  array<string, mixed>  $extra  other columns to save with the change (e.g. issue_date)
     *
     * @throws InvalidStatusTransition
     */
    public function transitionTo(string $to, ?User $actor = null, ?string $note = null, array $extra = []): static
    {
        $from = $this->status;

        if (! $this->canTransitionTo($to)) {
            throw InvalidStatusTransition::make(class_basename($this), $from, $to);
        }

        DB::transaction(function () use ($from, $to, $actor, $note, $extra) {
            $this->forceFill(array_merge($extra, ['status' => $to]));
            $this->onStatusChanging($from, $to, $actor);
            $this->save();

            $this->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $actor?->id,
                'note' => $note,
            ]);
        });

        if (method_exists($this, 'statusRecipient') && ($recipient = $this->statusRecipient())) {
            $recipient->notify(new StatusChanged($this, $from, $to, $note));
        }

        return $this;
    }

    /**
     * Hook for models to set extra columns on a change (completion_date, reviewed_by...).
     */
    protected function onStatusChanging(?string $from, string $to, ?User $actor): void
    {
        //
    }
}
