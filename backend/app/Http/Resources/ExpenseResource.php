<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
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
            'description' => $this->description,
            'amount' => $this->amount,
            'category' => $this->category,
            'expense_date' => $this->expense_date?->format('Y-m-d'),
            'receipt_path' => $this->receipt_path,
            'vendor' => $this->vendor,
            'payment_method' => $this->payment_method,
            'notes' => $this->notes,
            'is_billable' => $this->is_billable,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            
            // Relationships
            'project' => new ProjectResource($this->whenLoaded('project')),
        ];
    }
}
