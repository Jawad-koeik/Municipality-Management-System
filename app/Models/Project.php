<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'department_id', 'budget', 'start_date', 'end_date', 'status'])]
class Project extends Model
{
    use HasDocuments, HasFactory, HasStatusHistory, SoftDeletes {
        HasDocuments::documents as private documentRelation;
    }

    protected $attributes = [
        'status' => 'planned',
    ];

    /**
     * Allowed project status transitions.
     */
    public const STATUS_TRANSITIONS = [
        'planned' => ['in_progress', 'cancelled'],
        'in_progress' => ['on_hold', 'completed', 'cancelled'],
        'on_hold' => ['in_progress', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function documents(): MorphMany
    {
        return $this->documentRelation()->with('uploader');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
