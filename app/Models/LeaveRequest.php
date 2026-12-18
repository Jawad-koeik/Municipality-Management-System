<?php

namespace App\Models;

use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['employee_id', 'type', 'start_date', 'end_date', 'days', 'reason', 'status', 'reviewed_by', 'reviewed_at'])]
class LeaveRequest extends Model
{
    use HasStatusHistory, SoftDeletes;

    protected $attributes = [
        'status' => 'pending',
    ];

    public const STATUS_TRANSITIONS = [
        'pending' => ['approved', 'rejected', 'cancelled'],
        'approved' => ['cancelled'],
        'rejected' => [],
        'cancelled' => [],
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusRecipient(): ?User
    {
        return $this->employee?->user;
    }

    protected function onStatusChanging(?string $from, string $to, ?User $actor): void
    {
        if ($actor && in_array($to, ['approved', 'rejected'], true)) {
            $this->reviewed_by = $actor->id;
            $this->reviewed_at = now();
        }
    }
}
