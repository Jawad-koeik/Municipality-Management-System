<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

/**
 * Stores uploaded files privately (storage/app/private, never public/) and
 * links them to their parent record with uploader + version metadata (BR-05).
 *
 * In a FormRequest:   'document' => DocumentService::RULES,
 * In a controller:    $documents->store($request->file('document'), $permit, $request->user());
 * Download link:      route('documents.download', $document)
 */
class DocumentService
{
    /** Validation rules for one uploaded file (TDD 6.3). */
    public const RULES = ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];

    public const DISK = 'local';

    public function store(UploadedFile $file, Model $documentable, User $uploader, ?string $title = null): Document
    {
        $title ??= pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $version = 1 + (int) Document::query()
            ->where('documentable_type', $documentable->getMorphClass())
            ->where('documentable_id', $documentable->getKey())
            ->where('title', $title)
            ->max('version');

        $path = $file->store(
            'documents/'.$documentable->getMorphClass().'/'.$documentable->getKey(),
            self::DISK,
        );

        return Document::create([
            'title' => $title,
            'uploaded_by' => $uploader->id,
            'documentable_type' => $documentable->getMorphClass(),
            'documentable_id' => $documentable->getKey(),
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'version' => $version,
        ]);
    }
}
