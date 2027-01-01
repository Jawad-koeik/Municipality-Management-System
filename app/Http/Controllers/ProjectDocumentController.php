<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectDocumentRequest;
use App\Models\Project;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;

class ProjectDocumentController extends Controller
{
    public function store(StoreProjectDocumentRequest $request, Project $project, DocumentService $documents): RedirectResponse
    {
        $documents->store(
            $request->file('document'),
            $project,
            $request->user(),
            $request->validated('title'),
        );

        return redirect()->route('projects.show', $project)
            ->with('success', __('Document uploaded successfully.'));
    }
}
