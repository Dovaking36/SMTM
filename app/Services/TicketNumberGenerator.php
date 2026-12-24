<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Str;

class TicketNumberGenerator
{
    public function placeholder(): string
    {
        return 'TMP-'.Str::ulid();
    }

    public function format(Ticket $ticket): string
    {
        return sprintf('TKT-%06d', $ticket->getKey());
    }
}
