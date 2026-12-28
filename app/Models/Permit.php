<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCitizen;
use App\Models\Concerns\HasDocuments;
use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['type', 'applicant_id', 'issue_date', 'expiry_date', 'renewal_of_id'])]
class Permit extends Model
{
    use BelongsToCitizen, HasDocuments, HasFactory, HasStatusHistory, SoftDeletes;

    protected $attributes = [
        'status' => 'submitted',
    ];

    public const TYPES = ['business', 'construction', 'vehicle', 'event'];

    /** TDD 7.2: submitted → under_review → approved | rejected; approved → expired */
    public const STATUS_TRANSITIONS = [
        'submitted' => ['under_review', 'rejected'],
        'under_review' => ['approved', 'rejected'],
        'approved' => ['expired'],
        'rejected' => [],
        'expired' => [],
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function citizenForeignKey(): string
    {
        return 'applicant_id';
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Citizen::class, 'applicant_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function renewalOf(): BelongsTo
    {
        return $this->belongsTo(Permit::class, 'renewal_of_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(Permit::class, 'renewal_of_id');
    }

    public function bills(): MorphMany
    {
        return $this->morphMany(Bill::class, 'billable');
    }

    protected function onStatusChanging(?string $from, string $to, ?User $actor): void
    {
        if ($actor && in_array($to, ['approved', 'rejected'], true)) {
            $this->reviewed_by = $actor->id;
        }
    }
}
