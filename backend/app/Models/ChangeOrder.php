<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChangeOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'change_order_number',
        'description',
        'reason',
        'status',
        'cost_change',
        'time_change_days',
        'requested_at',
        'approved_at',
        'rejected_at',
        'notes',
    ];

    protected $casts = [
        'cost_change' => 'decimal:2',
        'time_change_days' => 'integer',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    /**
     * Change order statuses
     */
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    /**
     * Get the project this change order belongs to
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Generate change order number
     */
    public static function generateChangeOrderNumber($projectId)
    {
        $lastChangeOrder = self::where('project_id', $projectId)->latest('id')->first();
        $number = $lastChangeOrder ? (int)substr($lastChangeOrder->change_order_number, -3) + 1 : 1;
        return 'CO-' . $projectId . '-' . str_pad($number, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Check if change order is pending
     */
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Approve change order
     */
    public function approve()
    {
        $this->update([
            'status' => self::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        // Update project budget and timeline
        $this->project->increment('total_budget', $this->cost_change);
        
        if ($this->time_change_days > 0) {
            $this->project->update([
                'estimated_end_date' => $this->project->estimated_end_date->addDays($this->time_change_days)
            ]);
        }
    }
}