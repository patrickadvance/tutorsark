<?php

namespace App\Modules\Universal\SupportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use App\Modules\Universal\SupportManagement\Models\TicketReply;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SupportDocumentController extends Controller
{
    /**
     * Inline-serve a support ticket attachment.
     * Access: submitter, assigned agent, or platform staff.
     */
    public function download(Document $document): Response
    {
        $user  = Auth::user();
        $owner = $document->documentable;

        $canAccess = $user->is_platform_staff
            || $document->uploaded_by === $user->id
            || ($owner instanceof SupportTicket && $owner->submitter_id === $user->id)
            || ($owner instanceof TicketReply   && $owner->ticket->submitter_id === $user->id);

        abort_unless($canAccess, 403);
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        $contents = Storage::disk($document->disk)->get($document->path);

        return response($contents, 200, [
            'Content-Type'        => $document->mime_type,
            'Content-Disposition' => 'inline; filename="' . $document->original_name . '"',
            'Content-Length'      => $document->size,
        ]);
    }
}


