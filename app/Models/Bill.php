<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCitizen;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['citizen_id', 'bill_type', 'description', 'amount', 'period_start', 'period_end', 'due_date', 'billable_type', 'billable_id', 'issued_by'])]
class Bill extends Model
{
    use BelongsToCitizen,HasFactory, SoftDeletes;

    protected $attributes = [
        'status' => 'unpaid',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** What the bill is for, e.g. a Permit (permit_fee). */
    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isUnpaid(): bool
    {
        return $this->status === 'unpaid';
    }
}
