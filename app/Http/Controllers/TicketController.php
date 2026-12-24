<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Role;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $user = $request->user();
        $query = Ticket::with(['status', 'priority', 'requester', 'assignee'])
            ->latest();

        if (! $user->isStaff()) {
            $query->requestedBy($user);
        }

        $tickets = $query->paginate(25);

        return view('tickets.index', compact('tickets'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Ticket::class);

        return view('tickets.create', [
            'priorities' => TicketPriority::active()->ordered()->get(['id', 'name']),
            'categories' => TicketCategory::active()->orderBy('name')->get(['id', 'parent_id', 'name']),
            'departments' => Department::active()->orderBy('name')->get(['id', 'name']),
            'policies' => SlaPolicy::active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Ticket::class);

        $user = $request->user();
        $companyId = $user->company_id;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority_id' => ['required', Rule::exists('ticket_priorities', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->where('is_active', true))],
            'category_id' => ['nullable', Rule::exists('ticket_categories', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->where('is_active', true))],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->where('is_active', true))],
            'sla_policy_id' => ['nullable', Rule::exists('sla_policies', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->where('is_active', true))],
            'attachments' => ['sometimes', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip'],
        ]);

        $data['requester_id'] = $user->id;

        $ticket = $this->tickets->create($data, $user);

        if (isset($data['attachments'])) {
            foreach ($data['attachments'] as $file) {
                $path = $file->store("tickets/{$ticket->id}", 'public');

                $this->tickets->addAttachment($ticket, $user, [
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        return redirect()->route('tickets.show', $ticket);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $user = $request->user();

        $ticket->load([
            'status', 'priority', 'category', 'department', 'requester', 'assignee', 'slaPolicy',
        ]);

        if ($user->can('viewInternal', $ticket)) {
            $ticket->load(['comments.user', 'attachments.user', 'history.user']);
            $statuses = TicketStatus::active()->ordered()->get(['id', 'name', 'is_closed']);
        } else {
            $ticket->load([
                'comments' => fn ($query) => $query->visibleToRequester()->with('user')->orderBy('created_at')->orderBy('id'),
                'attachments' => fn ($query) => $query->where(function ($query): void {
                    $query->whereNull('comment_id')
                        ->orWhereHas('comment', fn ($commentQuery) => $commentQuery->visibleToRequester());
                })->with('user'),
            ]);
            $statuses = new Collection;
        }

        return view('tickets.show', [
            'ticket' => $ticket,
            'statuses' => $statuses,
            'assignees' => $user->can('assign', $ticket)
                ? User::active()
                    ->whereHas('role', fn ($roleQuery) => $roleQuery->whereIn('name', [Role::ADMIN, Role::EMPLOYEE]))
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : new Collection,
        ]);
    }

    public function edit(Request $request, Ticket $ticket): View
    {
        Gate::authorize('update', $ticket);

        $policies = SlaPolicy::active()->orderBy('name')->get(['id', 'name']);

        if ($ticket->sla_policy_id !== null && ! $policies->contains('id', $ticket->sla_policy_id)) {
            $policies->push($ticket->slaPolicy);
        }

        return view('tickets.edit', [
            'ticket' => $ticket,
            'priorities' => TicketPriority::active()->ordered()->get(['id', 'name']),
            'categories' => TicketCategory::active()->orderBy('name')->get(['id', 'parent_id', 'name']),
            'departments' => Department::active()->orderBy('name')->get(['id', 'name']),
            'policies' => $policies,
        ]);
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        $user = $request->user();
        $companyId = $user->company_id;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority_id' => ['required', Rule::exists('ticket_priorities', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->where('is_active', true))],
            'category_id' => ['nullable', Rule::exists('ticket_categories', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->where('is_active', true))],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->where('is_active', true))],
            'sla_policy_id' => ['nullable', Rule::exists('sla_policies', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->where('is_active', true))],
        ]);

        $this->tickets->updateDetails($ticket, $data, $user);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', 'Заявка обновлена.');
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('assign', $ticket);

        $user = $request->user();

        $staffRoleIds = Role::query()
            ->whereIn('name', [Role::ADMIN, Role::EMPLOYEE])
            ->pluck('id');

        $data = $request->validate([
            'assignee_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('company_id', $user->company_id)->where('is_active', true)->whereIn('role_id', $staffRoleIds))],
        ]);

        $assignee = empty($data['assignee_id'])
            ? null
            : User::query()->findOrFail($data['assignee_id']);

        $this->tickets->assign($ticket, $assignee, $user);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', 'Исполнитель обновлён.');
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('updateStatus', $ticket);

        $user = $request->user();

        $data = $request->validate([
            'status_id' => ['required', Rule::exists('ticket_statuses', 'id')->where(fn ($query) => $query->where('company_id', $user->company_id)->where('is_active', true))],
        ]);

        $this->tickets->updateStatus(
            $ticket,
            TicketStatus::query()->findOrFail($data['status_id']),
            $user,
        );

        return redirect()->route('tickets.show', $ticket);
    }

    public function storeComment(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('comment', $ticket);

        $user = $request->user();

        $data = $request->validate([
            'body' => ['required', 'string'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $isInternal = (bool) ($data['is_internal'] ?? false);

        if ($isInternal && ! $user->can('viewInternal', $ticket)) {
            abort(403);
        }

        $this->tickets->addComment(
            $ticket,
            $user,
            $data['body'],
            $isInternal,
        );

        return redirect()->route('tickets.show', $ticket);
    }

    public function storeAttachment(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('attach', $ticket);

        $user = $request->user();

        $data = $request->validate([
            'attachments' => ['required', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip'],
        ]);

        foreach ($data['attachments'] as $file) {
            $path = $file->store("tickets/{$ticket->id}", 'public');

            $this->tickets->addAttachment($ticket, $user, [
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', 'Файлы прикреплены.');
    }

    public function downloadAttachment(TicketAttachment $attachment): StreamedResponse
    {
        $ticket = $attachment->ticket;

        Gate::authorize(
            $attachment->comment?->is_internal === true ? 'viewInternal' : 'view',
            $ticket,
        );

        if (! Storage::disk('public')->exists($attachment->file_path)) {
            abort(404);
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->file_name);
    }
}
