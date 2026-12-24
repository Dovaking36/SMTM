<?php

namespace App\Services;

use App\Models\Asset;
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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TicketService
{
    public function __construct(private readonly TicketNumberGenerator $numbers) {}

    /**
     * @param  array{title: string, description: string, requester_id: int, priority_id: int, status_id?: int|null, assignee_id?: int|null, department_id?: int|null, category_id?: int|null, asset_id?: int|null, sla_policy_id?: int|null}  $data
     */
    public function create(array $data, ?User $actor = null): Ticket
    {
        return DB::transaction(function () use ($data, $actor): Ticket {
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
                'asset_id',
                'sla_policy_id',
            ]);

            $ticket = Ticket::query()->create($attributes + [
                'ticket_number' => $this->numbers->placeholder(),
                'status_id' => $status->id,
            ]);

            $ticket->update(['ticket_number' => $this->numbers->format($ticket)]);

            $this->recordHistory($ticket, $actor ?? $ticket->requester_id, 'status_id', null, $status->name);

            return $ticket->refresh();
        });
    }

    public function updateStatus(Ticket $ticket, TicketStatus $status, User $actor): Ticket
    {
        return DB::transaction(function () use ($ticket, $status, $actor): Ticket {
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
        $changes = Arr::only($changes, [
            'title',
            'description',
            'assignee_id',
            'department_id',
            'category_id',
            'priority_id',
            'asset_id',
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

            if ($lockedTicket->isDirty()) {
                $lockedTicket->save();
            }

            return $lockedTicket->refresh();
        });
    }

    public function addComment(Ticket $ticket, User $author, string $body, bool $isInternal = false): TicketComment
    {
        return DB::transaction(function () use ($ticket, $author, $body, $isInternal): TicketComment {
            $lockedTicket = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            $comment = TicketComment::query()->create([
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
        if ($comment !== null && (int) $comment->ticket_id !== (int) $ticket->id) {
            throw new InvalidArgumentException('The comment does not belong to the given ticket.');
        }

        return TicketAttachment::query()->create([
            'ticket_id' => $ticket->id,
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
            'asset_id' => Asset::query()->whereKey($value)->value('asset_tag') ?? (string) $value,
            'sla_policy_id' => SlaPolicy::query()->whereKey($value)->value('name') ?? (string) $value,
            default => (string) $value,
        };
    }

    private function recordHistory(Ticket $ticket, User|int $actor, string $field, ?string $oldValue, ?string $newValue): void
    {
        TicketHistory::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $actor instanceof User ? $actor->id : $actor,
            'field_name' => $field,
            'old_value' => $oldValue,
            'new_value' => $newValue,
        ]);
    }
}
