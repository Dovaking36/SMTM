<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAnyAllCompanies', Ticket::class);

        $companyId = $request->integer('company_id') ?: null;

        $tickets = Ticket::query()
            ->with(['company', 'status', 'priority', 'requester', 'assignee'])
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($request->integer('status_id'), fn ($query, $statusId) => $query->where('status_id', $statusId))
            ->when($request->integer('priority_id'), fn ($query, $priorityId) => $query->where('priority_id', $priorityId))
            ->recent()
            ->paginate(25)
            ->withQueryString();

        $companies = Company::query()->orderBy('name')->get(['id', 'name']);

        $statuses = $companyId === null
            ? new Collection
            : TicketStatus::query()->where('company_id', $companyId)->orderBy('sort_order')->get();

        $priorities = $companyId === null
            ? new Collection
            : TicketPriority::query()->where('company_id', $companyId)->orderBy('level')->get();

        return view('admin.tickets.index', compact('tickets', 'companies', 'statuses', 'priorities', 'companyId'));
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('viewAllCompanies', $ticket);

        $ticket->load([
            'company',
            'status',
            'priority',
            'category',
            'department',
            'requester',
            'assignee',
            'asset',
            'slaPolicy',
            'comments.user',
            'attachments.user',
            'history.user',
        ]);

        return view('admin.tickets.show', compact('ticket'));
    }
}
