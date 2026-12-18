<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCitizen;
use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['citizen_id', 'bill_id', 'amount', 'payment_type', 'method', 'date', 'status', 'receipt_number', 'recorded_by'])]
class Payment extends Model
{
    use BelongsToCitizen, HasStatusHistory, SoftDeletes;

    protected $attributes = [
        'status' => 'pending',
    ];

    public const TYPES = ['property_tax', 'water', 'electricity', 'waste', 'permit_fee'];

    /** TDD 7.2: pending → paid | failed; paid → refunded */
    public const STATUS_TRANSITIONS = [
        'pending' => ['paid', 'failed'],
        'paid' => ['refunded'],
        'failed' => [],
        'refunded' => [],
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'datetime',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
