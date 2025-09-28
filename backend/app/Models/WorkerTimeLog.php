<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkerTimeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'worker_assignment_id',
        'project_id',
        'worker_id',
        'task_id',
        'start_time',
        'end_time',
        'break_minutes',
        'total_hours',
        'description',
        'location',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'break_minutes' => 'integer',
        'total_hours' => 'decimal:2',
    ];

    /**
     * Get the worker assignment
     */
    public function workerAssignment()
    {
        return $this->belongsTo(WorkerAssignment::class);
    }

    /**
     * Get the project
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
     * Get the task
     */
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Calculate total hours when saving
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($timeLog) {
            if ($timeLog->start_time && $timeLog->end_time) {
                $totalMinutes = $timeLog->start_time->diffInMinutes($timeLog->end_time);
                $totalMinutes -= $timeLog->break_minutes ?? 0;
                $timeLog->total_hours = round($totalMinutes / 60, 2);
            }
        });
    }
}