<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(): View
    {
        $tickets = Ticket::with(['status', 'priority', 'requester', 'assignee'])
            ->latest()
            ->paginate(25);

        return view('tickets.index', compact('tickets'));
    }

    public function create(): View
    {
        return view('tickets.create', [
            'users' => User::orderBy('name')->get(['id', 'name']),
            'priorities' => TicketPriority::where('is_active', true)->orderBy('level')->get(['id', 'name']),
            'categories' => TicketCategory::orderBy('name')->get(['id', 'parent_id', 'name']),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'requester_id' => ['required', 'exists:users,id'],
            'priority_id' => ['required', 'exists:ticket_priorities,id'],
            'category_id' => ['nullable', 'exists:ticket_categories,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $status = TicketStatus::where('name', 'New')->firstOrFail();

        $ticket = DB::transaction(function () use ($data, $status) {
            $ticket = Ticket::create($data + [
                'ticket_number' => 'TMP-'.Str::ulid(),
                'status_id' => $status->id,
            ]);

            $ticket->update(['ticket_number' => sprintf('TKT-%06d', $ticket->id)]);

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id' => $ticket->requester_id,
                'field_name' => 'status_id',
                'old_value' => null,
                'new_value' => $status->name,
            ]);

            return $ticket;
        });

        return redirect()->route('tickets.show', $ticket);
    }

    public function show(Ticket $ticket): View
    {
        $ticket->load([
            'status', 'priority', 'category', 'department', 'requester', 'assignee', 'asset', 'slaPolicy',
            'comments.user', 'attachments', 'history.user',
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
            'statuses' => TicketStatus::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'is_closed']),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status_id' => ['required', 'exists:ticket_statuses,id'],
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $newStatus = TicketStatus::findOrFail($data['status_id']);

        DB::transaction(function () use ($ticket, $newStatus, $data) {
            $oldStatusName = $ticket->status?->name;
            $updates = ['status_id' => $newStatus->id];

            if ($newStatus->is_closed) {
                if ($ticket->closed_at === null) {
                    $updates['closed_at'] = now();
                }
                if ($ticket->resolved_at === null) {
                    $updates['resolved_at'] = now();
                }
            } else {
                $updates['closed_at'] = null;
                if ($ticket->first_response_at === null) {
                    $updates['first_response_at'] = now();
                }
            }

            $ticket->update($updates);

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id' => $data['user_id'],
                'field_name' => 'status_id',
                'old_value' => $oldStatusName,
                'new_value' => $newStatus->name,
            ]);
        });

        return redirect()->route('tickets.show', $ticket);
    }

    public function storeComment(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string'],
            'user_id' => ['required', 'exists:users,id'],
            'is_internal' => ['boolean'],
        ]);

        TicketComment::create($data + ['ticket_id' => $ticket->id]);

        return redirect()->route('tickets.show', $ticket);
    }
}
