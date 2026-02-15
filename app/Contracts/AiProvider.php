<?php

namespace App\Contracts;

use App\DTOs\TicketAnalysis;

interface AiProvider
{
    public function analyzeTicket(string $description): TicketAnalysis;
}
