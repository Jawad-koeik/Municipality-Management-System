<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'description', 'date', 'target_audience', 'created_by', 'department_id'])]
class Event extends Model
{
    use HasFactory, SoftDeletes;

    public const FOR_ALL = 'all';

    public const FOR_CITIZENS = 'citizens';

    /** With a department: only the staff of that department. Without one: all staff. */
    public const FOR_STAFF = 'staff';

    /** English labels; Arabic comes from lang/ar.json. */
    public const AUDIENCES = [
        self::FOR_ALL => 'Everyone',
        self::FOR_CITIZENS => 'Citizens only',
        self::FOR_STAFF => 'Staff only',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function audienceLabel(): string
    {
        return __(self::AUDIENCES[$this->target_audience] ?? $this->target_audience);
    }

    /** Events anyone may see without logging in (home page). */
    public function scopeForPublic(Builder $query): void
    {
        $query->whereIn('target_audience', [self::FOR_ALL, self::FOR_CITIZENS]);
    }

    /** Events meant for this user. Admin sees everything. Keep in step with audience(). */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where(function (Builder $query) use ($user) {
            $query->where('target_audience', self::FOR_ALL);

            if ($user->isCitizen()) {
                $query->orWhere('target_audience', self::FOR_CITIZENS);
            }

            if ($user->isStaff()) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('target_audience', self::FOR_STAFF)
                    ->where(fn (Builder $query) => $query
                        ->whereNull('department_id')
                        ->orWhere('department_id', $user->department_id)));
            }
        });
    }

    /**
     * The users this event is meant for: the same rule as visibleTo(), seen from the other side.
     *
     * @return Builder<User>
     */
    public function audience(): Builder
    {
        return match ($this->target_audience) {
            self::FOR_ALL => User::query(),
            self::FOR_CITIZENS => User::whereRelation('role', 'slug', Role::CITIZEN),
            self::FOR_STAFF => User::whereHas('role', fn (Builder $query) => $query->whereIn('slug', Role::STAFF))
                ->when($this->department_id, fn (Builder $query, $id) => $query->where('department_id', $id)),
            default => User::whereRaw('1 = 0'),
        };
    }
}
