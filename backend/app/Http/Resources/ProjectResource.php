<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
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
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'estimated_start_date' => $this->estimated_start_date?->format('Y-m-d'),
            'estimated_end_date' => $this->estimated_end_date?->format('Y-m-d'),
            'actual_start_date' => $this->actual_start_date?->format('Y-m-d'),
            'actual_end_date' => $this->actual_end_date?->format('Y-m-d'),
            'total_budget' => $this->total_budget,
            'total_spent' => $this->total_spent,
            'remaining_budget' => $this->remaining_budget,
            'profit_margin' => $this->profit_margin,
            'address' => $this->address,
            'notes' => $this->notes,
            'progress_percentage' => $this->progress_percentage,
            'is_over_budget' => $this->isOverBudget(),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            
            // Relationships
            'client' => new UserResource($this->whenLoaded('client')),
            'manager' => new UserResource($this->whenLoaded('manager')),
            'quotes' => QuoteResource::collection($this->whenLoaded('quotes')),
            'tasks' => TaskResource::collection($this->whenLoaded('tasks')),
            'expenses' => ExpenseResource::collection($this->whenLoaded('expenses')),
            'photos' => PhotoResource::collection($this->whenLoaded('photos')),
            'change_orders' => $this->whenLoaded('changeOrders'),
            'worker_assignments' => $this->whenLoaded('workerAssignments'),
        ];
    }
}
