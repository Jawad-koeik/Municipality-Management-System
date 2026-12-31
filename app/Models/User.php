<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'role_id', 'department_id', 'password', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    #[Scope]
    protected function activeStaff(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereHas('role', fn (Builder $query) => $query->whereIn('slug', Role::STAFF));
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function citizen(): HasOne
    {
        return $this->hasOne(Citizen::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    /**
     * Check whether the user holds one of the given role slugs.
     */
    public function hasRole(string|array $slugs): bool
    {
        $roleSlug = $this->role?->slug;

        if (! $roleSlug) {
            return false;
        }

        return in_array($roleSlug, (array) $slugs, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isCitizen(): bool
    {
        return $this->hasRole(Role::CITIZEN);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(Role::STAFF);
    }

    /** Phone number used by the mock SMS channel. */
    public function routeNotificationForSms(): ?string
    {
        return $this->citizen?->contact;
    }
}
