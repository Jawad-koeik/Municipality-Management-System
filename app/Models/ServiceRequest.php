<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCitizen;
use App\Models\Concerns\HasDocuments;
use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['citizen_id', 'type', 'description', 'submission_date', 'completion_date'])]
class ServiceRequest extends Model
{
    use BelongsToCitizen, HasDocuments, HasFactory, HasStatusHistory, SoftDeletes;

    protected $attributes = [
        'status' => 'pending',
    ];

    protected $table = 'requests';

    public const TYPES = ['residency', 'birth', 'death', 'marriage', 'garbage', 'street_repair', 'complaint'];

    /** TDD 7.2: pending → in_review → approved | rejected; approved → completed */
    public const STATUS_TRANSITIONS = [
        'pending' => ['in_review', 'rejected'],
        'in_review' => ['approved', 'rejected'],
        'approved' => ['completed'],
        'rejected' => [],
        'completed' => [],
    ];

    protected function casts(): array
    {
        return [
            'submission_date' => 'datetime',
            'completion_date' => 'datetime',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(Citizen::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    protected function onStatusChanging(?string $from, string $to, ?User $actor): void
    {
        if ($actor) {
            $this->reviewed_by = $actor->id;
        }

        if ($to === 'completed') {
            $this->completion_date = now();
        }
    }
}
