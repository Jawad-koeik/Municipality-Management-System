<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class DocumentPolicy
{
    /**
     * You can download a document if you uploaded it or if you may view
     * the record it belongs to (checked with that record's own policy).
     */
    public function view(User $user, Document $document): bool
    {
        if ($document->uploaded_by === $user->id) {
            return true;
        }

        $parent = $document->documentable;

        return $parent !== null && Gate::forUser($user)->allows('view', $parent);
    }
}
