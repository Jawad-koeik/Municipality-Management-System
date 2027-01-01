<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class DocumentPolicy
{
    /**
     * Project documents always inherit the project's access rules; uploading
     * a project document does not grant permanent access to it.
     */
    public function view(User $user, Document $document): bool
    {
        if (in_array($document->documentable_type, [Project::class, (new Project)->getMorphClass()], true)) {
            $project = $document->documentable;

            return $project instanceof Project && Gate::forUser($user)->allows('view', $project);
        }

        if ($user->isAdmin() || $document->uploaded_by === $user->id) {
            return true;
        }

        $parent = $document->documentable;

        return $parent !== null && Gate::forUser($user)->allows('view', $parent);
    }
}
