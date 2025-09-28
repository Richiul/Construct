<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkerAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'worker_id',
        'task_id',
        'hourly_rate',
        'assigned_date',
        'start_date',
        'end_date',
        'hours_worked',
        'status',
        'skills',
        'notes',
    ];

    protected $casts = [
        'hourly_rate' => 'decimal:2',
        'assigned_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'hours_worked' => 'decimal:2',
        'skills' => 'array',
    ];

    /**
     * Assignment statuses
     */
    const STATUS_ASSIGNED = 'assigned';
    const STATUS_ACTIVE = 'active';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the project this assignment belongs to
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the worker
     */
    public function worker()
    {
        return $this->belongsTo(User::class, 'worker_id');
    }

    /**
     * Get the task (optional)
     */
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Calculate total labor cost for this assignment
     */
    public function getTotalCostAttribute()
    {
        return $this->hours_worked * $this->hourly_rate;
    }

    /**
     * Get worker time logs for this assignment
     */
    public function timeLogs()
    {
        return $this->hasMany(WorkerTimeLog::class);
    }
}