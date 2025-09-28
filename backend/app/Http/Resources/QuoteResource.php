<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'quote_number' => $this->quote_number,
            'status' => $this->status,
            'total_amount' => $this->total_amount,
            'labor_cost' => $this->labor_cost,
            'material_cost' => $this->material_cost,
            'profit_margin' => $this->profit_margin,
            'notes' => $this->notes,
            'valid_until' => $this->valid_until?->format('Y-m-d'),
            'approved_at' => $this->approved_at?->format('Y-m-d H:i:s'),
            'pdf_path' => $this->pdf_path,
            'is_expired' => $this->isExpired(),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            
            // Relationships
            'project' => new ProjectResource($this->whenLoaded('project')),
            'items' => $this->whenLoaded('items'),
        ];
    }
}
