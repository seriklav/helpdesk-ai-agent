<?php

namespace App\Services;

use App\Contracts\AiProvider;
use App\Enums\AnalysisStatus;
use App\Models\Ticket;

readonly class TicketService
{
    public function __construct(
        private AiProvider $aiProvider,
    ) {}

    public function analyzeAndEnrich(Ticket $ticket): void
    {
        $analysis = $this->aiProvider->analyzeTicket($ticket->description);

        $ticket->update([
            'category' => $analysis->category,
            'sentiment' => $analysis->sentiment,
            'urgency' => $analysis->urgency,
            'suggested_reply' => $analysis->reply,
            'analysis_status' => AnalysisStatus::Completed,
            'analysis_error' => null,
        ]);
    }
}
