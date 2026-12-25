<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAnyAllCompanies', Ticket::class);

        $companyId = $request->integer('company_id') ?: null;

        $sort = $request->string('sort')->toString();

        if (! in_array($sort, ['priority_desc', 'priority_asc', 'status_asc', 'status_desc'], true)) {
            $sort = null;
        }

        $tickets = Ticket::query()
            ->select('tickets.*')
            ->with(['company', 'status', 'priority', 'requester', 'assignee'])
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($request->integer('status_id'), fn ($query, $statusId) => $query->where('status_id', $statusId))
            ->when($request->integer('priority_id'), fn ($query, $priorityId) => $query->where('priority_id', $priorityId))
            ->when($sort !== null, function ($query) use ($sort) {
                $query->leftJoin('ticket_priorities', 'ticket_priorities.id', '=', 'tickets.priority_id')
                    ->leftJoin('ticket_statuses', 'ticket_statuses.id', '=', 'tickets.status_id');

                return match ($sort) {
                    'priority_desc' => $query->orderByDesc('ticket_priorities.level')->orderByDesc('tickets.id'),
                    'priority_asc' => $query->orderBy('ticket_priorities.level')->orderByDesc('tickets.id'),
                    'status_asc' => $query->orderBy('ticket_statuses.sort_order')->orderByDesc('tickets.id'),
                    'status_desc' => $query->orderByDesc('ticket_statuses.sort_order')->orderByDesc('tickets.id'),
                };
            })
            ->when($sort === null, fn ($query) => $query->recent())
            ->paginate(25)
            ->withQueryString();

        $companies = Company::query()->orderBy('name')->get(['id', 'name']);

        $statuses = TicketStatus::query()
            ->join('companies', 'companies.id', '=', 'ticket_statuses.company_id')
            ->select('ticket_statuses.*')
            ->when($companyId !== null, fn ($query) => $query->where('ticket_statuses.company_id', $companyId))
            ->with('company')
            ->orderBy('companies.name')
            ->orderBy('ticket_statuses.sort_order')
            ->get();

        $priorities = TicketPriority::query()
            ->join('companies', 'companies.id', '=', 'ticket_priorities.company_id')
            ->select('ticket_priorities.*')
            ->when($companyId !== null, fn ($query) => $query->where('ticket_priorities.company_id', $companyId))
            ->with('company')
            ->orderBy('companies.name')
            ->orderBy('ticket_priorities.level')
            ->get();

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
            'slaPolicy',
            'comments.user',
            'attachments.user',
            'history.user',
        ]);

        return view('admin.tickets.show', compact('ticket'));
    }
}
