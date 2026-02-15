<?php

namespace App\Jobs;

use App\Enums\AnalysisStatus;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyzeTicketJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly Ticket $ticket,
    ) {}

    public function handle(TicketService $service): void
    {
        $service->analyzeAndEnrich($this->ticket);

        Log::info('Ticket analyzed', ['ticket_id' => $this->ticket->id]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Ticket analysis permanently failed', [
            'ticket_id' => $this->ticket->id,
            'error' => $exception?->getMessage(),
        ]);

        $this->ticket->update([
            'analysis_status' => AnalysisStatus::Failed,
            'analysis_error' => $exception?->getMessage(),
        ]);
    }
}
