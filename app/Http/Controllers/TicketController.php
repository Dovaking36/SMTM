<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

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

        $ticket = $this->tickets->create($data);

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

        $this->tickets->updateStatus(
            $ticket,
            TicketStatus::findOrFail($data['status_id']),
            User::findOrFail($data['user_id']),
        );

        return redirect()->route('tickets.show', $ticket);
    }

    public function storeComment(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string'],
            'user_id' => ['required', 'exists:users,id'],
            'is_internal' => ['boolean'],
        ]);

        $this->tickets->addComment(
            $ticket,
            User::findOrFail($data['user_id']),
            $data['body'],
            (bool) ($data['is_internal'] ?? false),
        );

        return redirect()->route('tickets.show', $ticket);
    }
}
