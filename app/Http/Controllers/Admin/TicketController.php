<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(): View
    {
        $tickets = Ticket::query()
            ->with(['company', 'status', 'priority', 'requester', 'assignee'])
            ->latest()
            ->paginate(25);

        return view('admin.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket): View
    {
        $ticket->load([
            'company', 'status', 'priority', 'category', 'department', 'requester', 'assignee',
            'comments.user', 'attachments.user', 'history.user',
        ]);

        return view('admin.tickets.show', compact('ticket'));
    }
}
