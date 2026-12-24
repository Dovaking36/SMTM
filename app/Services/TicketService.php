<?php

namespace App\Services;

use App\Models\Department;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\Concerns\InteractsWithCompanyContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TicketService
{
    use InteractsWithCompanyContext;

    public function __construct(private readonly TicketNumberGenerator $numbers) {}

    /**
     * @param  array{title: string, description: string, requester_id: int, priority_id: int, status_id?: int|null, assignee_id?: int|null, department_id?: int|null, category_id?: int|null, sla_policy_id?: int|null}  $data
     */
    public function create(array $data, ?User $actor = null): Ticket
    {
        $this->companyId();
        $this->ensureActorBelongsToCompany($actor);

        return DB::transaction(function () use ($data, $actor): Ticket {
            $this->validateReferences($data, [
                'requester_id',
                'priority_id',
                'assignee_id',
                'department_id',
                'category_id',
                'sla_policy_id',
            ]);

            $status = isset($data['status_id'])
                ? TicketStatus::query()->findOrFail($data['status_id'])
                : TicketStatus::query()->where('name', 'New')->firstOrFail();

            $attributes = Arr::only($data, [
                'title',
                'description',
                'requester_id',
                'assignee_id',
                'department_id',
                'category_id',
                'priority_id',
                'sla_policy_id',
            ]);

            $ticket = Ticket::query()->create($attributes + [
                'ticket_number' => $this->numbers->placeholder(),
                'status_id' => $status->id,
            ]);

            [$firstResponseDueAt, $resolutionDueAt] = $this->slaDeadlines($ticket->sla_policy_id, $ticket->created_at);

            $ticket->update([
                'ticket_number' => $this->numbers->format($ticket),
                'first_response_due_at' => $firstResponseDueAt,
                'resolution_due_at' => $resolutionDueAt,
            ]);

            $this->recordHistory($ticket, $actor ?? $ticket->requester_id, 'status_id', null, $status->name);

            return $ticket->refresh();
        });
    }

    public function updateStatus(Ticket $ticket, TicketStatus $status, User $actor): Ticket
    {
        $this->companyId();
        $this->ensureActorBelongsToCompany($actor);

        return DB::transaction(function () use ($ticket, $status, $actor): Ticket {
            $status = TicketStatus::query()->findOrFail($status->id);
            $lockedTicket = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if ((int) $lockedTicket->status_id === (int) $status->id) {
                return $lockedTicket;
            }

            $oldStatusName = TicketStatus::query()->whereKey($lockedTicket->status_id)->value('name');

            $lockedTicket->update(['status_id' => $status->id] + $this->lifecycleUpdates($lockedTicket, $status));

            $this->recordHistory($lockedTicket, $actor, 'status_id', $oldStatusName, $status->name);

            return $lockedTicket->refresh();
        });
    }

    public function assign(Ticket $ticket, ?User $assignee, User $actor): Ticket
    {
        $this->companyId();
        $this->ensureActorBelongsToCompany($actor);

        if ($assignee !== null) {
            $assignee = User::query()->findOrFail($assignee->id);
        }

        return DB::transaction(function () use ($ticket, $assignee, $actor): Ticket {
            $lockedTicket = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if ((int) ($lockedTicket->assignee_id ?? 0) === (int) ($assignee?->id ?? 0)) {
                return $lockedTicket;
            }

            $oldAssigneeName = $lockedTicket->assignee_id === null
                ? null
                : User::query()->whereKey($lockedTicket->assignee_id)->value('name');

            $lockedTicket->update(['assignee_id' => $assignee?->id]);

            $this->recordHistory($lockedTicket, $actor, 'assignee_id', $oldAssigneeName, $assignee?->name);

            return $lockedTicket->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function updateDetails(Ticket $ticket, array $changes, User $actor): Ticket
    {
        $this->companyId();
        $this->ensureActorBelongsToCompany($actor);

        $changes = Arr::only($changes, [
            'title',
            'description',
            'assignee_id',
            'department_id',
            'category_id',
            'priority_id',
            'sla_policy_id',
        ]);

        $this->validateReferences($changes, [
            'assignee_id',
            'department_id',
            'category_id',
            'priority_id',
            'sla_policy_id',
        ]);

        return DB::transaction(function () use ($ticket, $changes, $actor): Ticket {
            $lockedTicket = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            foreach ($changes as $field => $newValue) {
                $oldValue = $lockedTicket->getAttribute($field);

                if ((string) ($oldValue ?? '') === (string) ($newValue ?? '')) {
                    continue;
                }

                $lockedTicket->setAttribute($field, $newValue);

                $this->recordHistory(
                    $lockedTicket,
                    $actor,
                    $field,
                    $this->displayValue($field, $oldValue),
                    $this->displayValue($field, $newValue),
                );
            }

            if (array_key_exists('sla_policy_id', $changes)) {
                [$firstResponseDueAt, $resolutionDueAt] = $this->slaDeadlines($lockedTicket->sla_policy_id, now());
                $lockedTicket->first_response_due_at = $firstResponseDueAt;
                $lockedTicket->resolution_due_at = $resolutionDueAt;
            }

            if ($lockedTicket->isDirty()) {
                $lockedTicket->save();
            }

            return $lockedTicket->refresh();
        });
    }

    public function addComment(Ticket $ticket, User $author, string $body, bool $isInternal = false): TicketComment
    {
        $this->companyId();
        $this->ensureActorBelongsToCompany($author);

        return DB::transaction(function () use ($ticket, $author, $body, $isInternal): TicketComment {
            $lockedTicket = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            $comment = TicketComment::query()->create([
                'company_id' => $lockedTicket->company_id,
                'ticket_id' => $lockedTicket->id,
                'user_id' => $author->id,
                'body' => $body,
                'is_internal' => $isInternal,
            ]);

            if (! $isInternal && $lockedTicket->first_response_at === null && (int) $lockedTicket->requester_id !== (int) $author->id) {
                $lockedTicket->update(['first_response_at' => now()]);
            }

            return $comment;
        });
    }

    /**
     * @param  array{file_name: string, file_path: string, mime_type: string, file_size: int}  $data
     */
    public function addAttachment(Ticket $ticket, User $uploader, array $data, ?TicketComment $comment = null): TicketAttachment
    {
        $this->companyId();
        $this->ensureActorBelongsToCompany($uploader);

        $ownedTicket = Ticket::query()->findOrFail($ticket->id);

        if ($comment !== null) {
            $ownedComment = TicketComment::query()->findOrFail($comment->id);

            if ((int) $ownedComment->ticket_id !== (int) $ownedTicket->id) {
                throw new InvalidArgumentException('The comment does not belong to the given ticket.');
            }

            $comment = $ownedComment;
        }

        return TicketAttachment::query()->create([
            'company_id' => $ownedTicket->company_id,
            'ticket_id' => $ownedTicket->id,
            'comment_id' => $comment?->id,
            'user_id' => $uploader->id,
            'file_name' => $data['file_name'],
            'file_path' => $data['file_path'],
            'mime_type' => $data['mime_type'],
            'file_size' => $data['file_size'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function lifecycleUpdates(Ticket $ticket, TicketStatus $newStatus): array
    {
        $now = now();
        $updates = [];

        if ($newStatus->is_closed) {
            $updates['resolved_at'] = $ticket->resolved_at ?? $now;
            $updates['closed_at'] = $ticket->closed_at ?? $now;
        } elseif (strcasecmp($newStatus->name, 'Resolved') === 0) {
            $updates['resolved_at'] = $ticket->resolved_at ?? $now;
            $updates['closed_at'] = null;
        } else {
            $updates['resolved_at'] = null;
            $updates['closed_at'] = null;
        }

        if ($ticket->first_response_at === null && strcasecmp($newStatus->name, 'New') !== 0) {
            $updates['first_response_at'] = $now;
        }

        return $updates;
    }

    /**
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    private function slaDeadlines(?int $policyId, Carbon $base): array
    {
        $policy = $policyId === null ? null : SlaPolicy::query()->find($policyId);

        if ($policy === null) {
            return [null, null];
        }

        return [
            $base->copy()->addMinutes($policy->response_time_minutes),
            $base->copy()->addMinutes($policy->resolution_time_minutes),
        ];
    }

    private function displayValue(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($field) {
            'assignee_id' => User::query()->whereKey($value)->value('name') ?? (string) $value,
            'department_id' => Department::query()->whereKey($value)->value('name') ?? (string) $value,
            'category_id' => TicketCategory::query()->whereKey($value)->value('name') ?? (string) $value,
            'priority_id' => TicketPriority::query()->whereKey($value)->value('name') ?? (string) $value,
            'sla_policy_id' => SlaPolicy::query()->whereKey($value)->value('name') ?? (string) $value,
            default => (string) $value,
        };
    }

    private function recordHistory(Ticket $ticket, User|int $actor, string $field, ?string $oldValue, ?string $newValue): void
    {
        TicketHistory::query()->create([
            'company_id' => $ticket->company_id,
            'ticket_id' => $ticket->id,
            'user_id' => $actor instanceof User ? $actor->id : $actor,
            'field_name' => $field,
            'old_value' => $oldValue,
            'new_value' => $newValue,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     */
    private function validateReferences(array $data, array $fields): void
    {
        $models = [
            'requester_id' => User::class,
            'assignee_id' => User::class,
            'department_id' => Department::class,
            'category_id' => TicketCategory::class,
            'priority_id' => TicketPriority::class,
            'sla_policy_id' => SlaPolicy::class,
        ];

        foreach ($fields as $field) {
            if (! array_key_exists($field, $data) || $data[$field] === null) {
                continue;
            }

            /** @var class-string<Model> $modelClass */
            $modelClass = $models[$field];
            $modelClass::query()->findOrFail($data[$field]);
        }
    }

    private function ensureActorBelongsToCompany(?User $actor): void
    {
        if ($actor !== null && (int) $actor->company_id !== $this->companyId()) {
            throw new InvalidArgumentException('The actor does not belong to the current company.');
        }
    }
}
