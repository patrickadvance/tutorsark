<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\AssignTicketRequest;
use App\Http\Requests\Staff\ChangeTicketPriorityRequest;
use App\Http\Requests\Staff\ChangeTicketStatusRequest;
use App\Models\User;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketPriority;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketStatus;
use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use App\Modules\Universal\SupportManagement\Notifications\TicketAssignedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SupportTicketController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', SupportTicket::class);

        $tickets = SupportTicket::with(['submitter', 'assignedAgent', 'category'])->withCount('replies')
            ->when(request('status'),   fn ($q, $v) => $q->where('status', $v))
            ->when(request('priority'), fn ($q, $v) => $q->where('priority', $v))
            ->when(request('search'),   fn ($q, $v) => $q->where('title', 'like', "%{$v}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('staff/support/tickets/Index', [
            'tickets'    => $tickets,
            'filters'    => request()->only('status', 'priority', 'search'),
            'statuses'   => SupportTicketStatus::options(),
            'priorities' => SupportTicketPriority::options(),
        ]);
    }

    public function show(SupportTicket $ticket): Response
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'submitter',
            'assignedAgent',
            'category',
            'documents',
            'replies' => fn ($q) => $q->with(['author', 'documents']),
        ]);

        return Inertia::render('staff/support/tickets/Show', [
            'ticket'             => $ticket,
            'statuses'           => SupportTicketStatus::options(),
            'priorities'         => SupportTicketPriority::options(),
            'agents'             => User::withoutSchoolScope()->where('is_platform_staff', true)->orderBy('name')->get(['id', 'name']),
            'isStaff'                => true,
            'attachmentDownloadBase' => url('/support/tickets/attachments'),
        ]);
    }

    public function changeStatus(ChangeTicketStatusRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $newStatus = $request->validated('status');

        if ($newStatus !== $ticket->status->value) {
            $ticket->changeStatus($newStatus);
        }

        return back()->with('success', 'Status updated.');
    }

    public function changePriority(ChangeTicketPriorityRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $ticket->update(['priority' => $request->validated('priority')]);

        return back()->with('success', 'Priority updated.');
    }

    public function assign(AssignTicketRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $newAssignedTo   = $request->validated('assigned_to');
        $previousAgentId = $ticket->assigned_to;

        $ticket->update(['assigned_to' => $newAssignedTo]);

        // Notify newly assigned agent when it changes to a different person
        if ($newAssignedTo && $newAssignedTo !== $previousAgentId) {
            $agent = User::withoutSchoolScope()->find($newAssignedTo);
            if ($agent) {
                $ticket->loadMissing('submitter');
                $agent->notify(new TicketAssignedNotification($ticket, Auth::user()));
            }
        }

        // Auto-transition status based on assignment
        $ticket->refresh();
        if ($newAssignedTo && $ticket->status === SupportTicketStatus::OPEN) {
            $ticket->changeStatus(SupportTicketStatus::ASSIGNED);
        } elseif (! $newAssignedTo && $ticket->status === SupportTicketStatus::ASSIGNED) {
            $ticket->changeStatus(SupportTicketStatus::OPEN);
        }

        return back()->with('success', $newAssignedTo ? 'Ticket assigned.' : 'Agent removed.');
    }
}
