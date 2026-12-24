<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id',
    'ticket_number',
    'title',
    'description',
    'requester_id',
    'assignee_id',
    'department_id',
    'category_id',
    'priority_id',
    'status_id',
    'sla_policy_id',
    'first_response_at',
    'first_response_due_at',
    'resolved_at',
    'resolution_due_at',
    'closed_at',
])]
class Ticket extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected function casts(): array
    {
        return [
            'first_response_at' => 'datetime',
            'first_response_due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'closed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereHas('status', fn (Builder $statusQuery) => $statusQuery->where('is_closed', false));
    }

    #[Scope]
    protected function assignedTo(Builder $query, User|int $user): void
    {
        $query->where('assignee_id', $user instanceof User ? $user->id : $user);
    }

    #[Scope]
    protected function requestedBy(Builder $query, User|int $user): void
    {
        $query->where('requester_id', $user instanceof User ? $user->id : $user);
    }

    #[Scope]
    protected function recent(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(TicketPriority::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(TicketStatus::class);
    }

    public function slaPolicy(): BelongsTo
    {
        return $this->belongsTo(SlaPolicy::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(TicketHistory::class);
    }
}
