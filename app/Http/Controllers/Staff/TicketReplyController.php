<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Documents\UploadDocument;
use App\Enums\DocumentCategory;
use App\Enums\DocumentVisibility;
use App\Http\Controllers\Controller;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketStatus;
use App\Modules\Universal\SupportManagement\Http\Requests\StoreTicketReplyRequest;
use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use App\Modules\Universal\SupportManagement\Models\TicketReply;
use App\Modules\Universal\SupportManagement\Notifications\TicketReplyNotification;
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
            'ticket_id' => $ticket->id,
            'user_id'   => Auth::id(),
        ]);

        foreach ($attachments as $file) {
            $uploadDocument->handle($reply, $file, [
                'category'   => DocumentCategory::GENERAL->value,
                'visibility' => DocumentVisibility::PRIVATE->value,
                'folder'     => 'support-tickets/' . $ticket->uuid . '/replies',
            ], Auth::id());
        }

        // Auto-transition to in_progress on first public staff reply
        if ($reply->is_internal === false && $ticket->status === SupportTicketStatus::ASSIGNED) {
            $ticket->changeStatus(SupportTicketStatus::IN_PROGRESS);
        }

        // Notify submitter by email if opted in and this is a public reply
        if ($reply->is_internal === false && $ticket->notify_via_email) {
            $ticket->loadMissing('submitter');
            $reply->load('author');
            $ticket->submitter->notify(new TicketReplyNotification($ticket, $reply));
        }

        return back()->with('success', 'Reply posted.');
    }

    public function destroy(SupportTicket $ticket, TicketReply $reply): RedirectResponse
    {
        $this->authorize('delete', $reply);

        $reply->delete();

        return back()->with('success', 'Reply deleted.');
    }
}
