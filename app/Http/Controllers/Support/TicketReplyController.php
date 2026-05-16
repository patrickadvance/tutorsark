<?php

namespace App\Http\Controllers\Support;

use App\Actions\Documents\UploadDocument;
use App\Enums\DocumentCategory;
use App\Enums\DocumentVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Support\StoreTicketReplyRequest;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class TicketReplyController extends Controller
{
    public function store(StoreTicketReplyRequest $request, SupportTicket $ticket, UploadDocument $uploadDocument): RedirectResponse
    {
        $this->authorize('reply', $ticket);

        $validated   = $request->validated();
        $attachments = Arr::pull($validated, 'attachments', []);

        $reply = TicketReply::create([
            ...$validated,
            'ticket_id'   => $ticket->id,
            'user_id'     => Auth::id(),
            'is_internal' => false, // School users can never post internal notes
        ]);

        foreach ($attachments as $file) {
            $uploadDocument->handle($reply, $file, [
                'category'   => DocumentCategory::GENERAL->value,
                'visibility' => DocumentVisibility::PRIVATE->value,
                'folder'     => 'support-tickets/' . $ticket->uuid . '/replies',
            ], Auth::id());
        }

        return back()->with('success', 'Reply posted.');
    }

    public function destroy(SupportTicket $ticket, TicketReply $reply): RedirectResponse
    {
        $this->authorize('delete', $reply);

        TicketReply::query()->whereKey($reply->getKey())->delete();

        return back()->with('success', 'Reply deleted.');
    }
}
