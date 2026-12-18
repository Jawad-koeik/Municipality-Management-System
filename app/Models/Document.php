<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stored file linked to its parent record (BR-05). Create through
 * App\Services\DocumentService, download through route('documents.download').
 */
#[Fillable(['title', 'uploaded_by', 'documentable_type', 'documentable_id', 'disk', 'path', 'original_name', 'mime_type', 'size', 'version'])]
class Document extends Model
{
    use SoftDeletes;

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
