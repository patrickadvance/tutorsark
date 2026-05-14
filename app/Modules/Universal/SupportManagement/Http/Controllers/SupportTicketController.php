<?php

namespace App\Modules\Universal\SupportManagement\Http\Controllers;

use App\Actions\Documents\UploadDocument;
use App\Enums\DocumentCategory;
use App\Enums\DocumentVisibility;
use App\Http\Controllers\Controller;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketPriority;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketStatus;
use App\Modules\Universal\SupportManagement\Http\Requests\StoreSupportTicketRequest;
use App\Modules\Universal\SupportManagement\Http\Requests\UpdateSupportTicketRequest;
use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use App\Modules\Universal\SupportManagement\Models\TicketCategory;
use App\Modules\Universal\SupportManagement\Notifications\TicketCreatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SupportTicketController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', SupportTicket::class);

        $tickets = SupportTicket::with(['category'])->withCount('replies')
            ->where('submitter_id', Auth::id())
            ->when(request('status'),   fn ($q, $v) => $q->where('status', $v))
            ->when(request('priority'), fn ($q, $v) => $q->where('priority', $v))
            ->when(request('search'),   fn ($q, $v) => $q->where('title', 'like', "%{$v}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('school/modules/support-management/tickets/Index', [
            'tickets'    => $tickets,
            'filters'    => request()->only('status', 'priority', 'search'),
            'statuses'   => SupportTicketStatus::options(),
            'priorities' => SupportTicketPriority::options(),
            'categories' => TicketCategory::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function store(StoreSupportTicketRequest $request, UploadDocument $uploadDocument): RedirectResponse
    {
        $this->authorize('create', SupportTicket::class);

        $validated   = $request->validated();
        $attachments = Arr::pull($validated, 'attachments', []);
        $priority    = SupportTicketPriority::from($validated['priority']);

        $ticket = SupportTicket::create([
            ...$validated,
            'submitter_id' => Auth::id(),
            'status'       => SupportTicketStatus::OPEN->value,
            'due_at'       => now()->addHours($priority->slaHours()),
        ]);

        foreach ($attachments as $file) {
            $uploadDocument->handle($ticket, $file, [
                'category'   => DocumentCategory::GENERAL->value,
                'visibility' => DocumentVisibility::PRIVATE->value,
                'folder'     => 'support-tickets/' . $ticket->uuid,
            ], Auth::id());
        }

        // Notify submitter that their ticket was received
        Auth::user()->notify(new TicketCreatedNotification($ticket));

        return redirect()->route('school.support-management.tickets.show', $ticket)
            ->with('success', 'Ticket submitted successfully.');
    }

    public function show(SupportTicket $ticket): Response
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'category',
            'submitter',
            'assignedAgent',
            'documents',
            'replies' => fn ($q) => $q->where('is_internal', false)->with(['author', 'documents']),
        ]);

        return Inertia::render('school/modules/support-management/tickets/Show', [
            'ticket'               => $ticket,
            'statuses'             => SupportTicketStatus::options(),
            'priorities'           => SupportTicketPriority::options(),
            'isStaff'              => false,
            'attachmentDownloadBase' => url('/support/tickets/attachments'),
        ]);
    }

    public function update(UpdateSupportTicketRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('view', $ticket); // submitter can only update their own preferences

        // Only allow submitters to update their own notification preference
        $data = $request->safe()->only(['notify_via_email']);

        if (!empty($data)) {
            $ticket->update($data);
        }

        return back()->with('success', 'Preferences updated.');
    }
}
