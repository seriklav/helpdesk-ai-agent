<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'analysis_status' => $this->analysis_status,
            'category' => $this->category,
            'sentiment' => $this->sentiment,
            'urgency' => $this->urgency,
            'suggested_reply' => $this->suggested_reply,
            'analysis_error' => $this->when($this->analysis_error !== null, $this->analysis_error),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
