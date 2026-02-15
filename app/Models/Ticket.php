<?php

namespace App\Models;

use App\Enums\AnalysisStatus;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'title',
        'description',
        'status',
        'analysis_status',
        'category',
        'sentiment',
        'urgency',
        'suggested_reply',
        'analysis_error',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'analysis_status' => AnalysisStatus::class,
        ];
    }
}
