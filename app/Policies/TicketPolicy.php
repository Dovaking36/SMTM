<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if (! $this->sameCompany($user, $ticket)) {
            return false;
        }

        return $user->isStaff() || (int) $ticket->requester_id === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->company?->is_active === true;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $this->viewInternal($user, $ticket);
    }

    public function updateStatus(User $user, Ticket $ticket): bool
    {
        return $this->viewInternal($user, $ticket);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $this->viewInternal($user, $ticket);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function attach(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function viewInternal(User $user, Ticket $ticket): bool
    {
        return $this->sameCompany($user, $ticket) && $user->isStaff();
    }

    public function viewHistory(User $user, Ticket $ticket): bool
    {
        return $this->viewInternal($user, $ticket);
    }

    public function viewAnyAllCompanies(User $user): bool
    {
        return $user->isAppAdmin();
    }

    public function viewAllCompanies(User $user, Ticket $ticket): bool
    {
        return $user->isAppAdmin();
    }

    private function sameCompany(User $user, Ticket $ticket): bool
    {
        return (int) $ticket->company_id === (int) $user->company_id;
    }
}
