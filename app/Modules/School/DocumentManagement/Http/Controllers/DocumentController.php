<?php

namespace App\Modules\School\DocumentManagement\Http\Controllers;

use App\Actions\Documents\DeleteDocument;
use App\Actions\Documents\UpdateDocument;
use App\Actions\Documents\UploadDocument;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentRequirement;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreDocumentRequest $request, UploadDocument $action): RedirectResponse
    {
        $validated = $request->validated();

        // Resolve the owner model
        $ownerClass = $validated['documentable_type'];
        $owner = $ownerClass::findOrFail($validated['documentable_id']);

        // Resolve requirement by UUID if provided
        $requirementId = null;
        if (! empty($validated['document_requirement_id'])) {
            $req           = DocumentRequirement::where('uuid', $validated['document_requirement_id'])->firstOrFail();
            $requirementId = $req->id;
        }

        $action->handle(
            $owner,
            $request->file('file'),
            array_merge($validated, ['document_requirement_id' => $requirementId]),
            Auth::id(),
        );

        return back()->with('success', 'Document uploaded successfully.');
    }

    public function update(UpdateDocumentRequest $request, Document $document, UpdateDocument $action): RedirectResponse
    {
        $action->handle($document, $request->validated());

        return back()->with('success', 'Document updated successfully.');
    }

    public function destroy(Document $document, DeleteDocument $action): RedirectResponse
    {
        $this->authorize('delete', $document);

        $action->handle($document);

        return back()->with('success', 'Document deleted successfully.');
    }

    public function download(Document $document): Response
    {
        $this->authorize('download', $document);

        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        $contents = Storage::disk($document->disk)->get($document->path);

        return response($contents, 200, [
            'Content-Type'        => $document->mime_type,
            'Content-Disposition' => 'attachment; filename="' . $document->original_name . '"',
            'Content-Length'      => $document->size,
        ]);
    }

    public function preview(Document $document): Response
    {
        $this->authorize('download', $document);

        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        $contents = Storage::disk($document->disk)->get($document->path);

        return response($contents, 200, [
            'Content-Type'        => $document->mime_type,
            'Content-Disposition' => 'inline; filename="' . $document->original_name . '"',
            'Content-Length'      => $document->size,
        ]);
    }
}
