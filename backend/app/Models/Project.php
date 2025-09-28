<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'client_id',
        'manager_id',
        'status',
        'estimated_start_date',
        'estimated_end_date',
        'actual_start_date',
        'actual_end_date',
        'total_budget',
        'total_spent',
        'profit_margin',
        'address',
        'notes',
    ];

    protected $casts = [
        'estimated_start_date' => 'date',
        'estimated_end_date' => 'date',
        'actual_start_date' => 'date',
        'actual_end_date' => 'date',
        'total_budget' => 'decimal:2',
        'total_spent' => 'decimal:2',
        'profit_margin' => 'decimal:2',
    ];

    /**
     * Project statuses
     */
    const STATUS_PLANNED = 'planned';
    const STATUS_ACTIVE = 'active';
    const STATUS_ON_HOLD = 'on_hold';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the client for this project
     */
    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * Get the manager for this project
     */
    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Get all quotes for this project
     */
    public function quotes()
    {
        return $this->hasMany(Quote::class);
    }

    /**
     * Get the approved quote
     */
    public function approvedQuote()
    {
        return $this->hasOne(Quote::class)->where('status', 'approved');
    }

    /**
     * Get all change orders for this project
     */
    public function changeOrders()
    {
        return $this->hasMany(ChangeOrder::class);
    }

    /**
     * Get all tasks for this project
     */
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Get all expenses for this project
     */
    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Get all photos for this project
     */
    public function photos()
    {
        return $this->hasMany(Photo::class);
    }

    /**
     * Get all worker assignments for this project
     */
    public function workerAssignments()
    {
        return $this->hasMany(WorkerAssignment::class);
    }

    /**
     * Calculate remaining budget
     */
    public function getRemainingBudgetAttribute()
    {
        return $this->total_budget - $this->total_spent;
    }

    /**
     * Calculate project progress percentage
     */
    public function getProgressPercentageAttribute()
    {
        $totalTasks = $this->tasks()->count();
        if ($totalTasks === 0) return 0;

        $completedTasks = $this->tasks()->where('status', 'completed')->count();
        return round(($completedTasks / $totalTasks) * 100, 2);
    }

    /**
     * Check if project is overbudget
     */
    public function isOverBudget()
    {
        return $this->total_spent > $this->total_budget;
    }
}