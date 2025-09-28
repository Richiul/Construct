<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'description',
        'amount',
        'category',
        'expense_date',
        'receipt_path',
        'vendor',
        'payment_method',
        'notes',
        'is_billable',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
        'is_billable' => 'boolean',
    ];

    /**
     * Expense categories
     */
    const CATEGORY_MATERIALS = 'materials';
    const CATEGORY_LABOR = 'labor';
    const CATEGORY_EQUIPMENT = 'equipment';
    const CATEGORY_PERMITS = 'permits';
    const CATEGORY_TRANSPORTATION = 'transportation';
    const CATEGORY_OTHER = 'other';

    /**
     * Get the project this expense belongs to
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Update project total spent when expense is created/updated
     */
    protected static function boot()
    {
        parent::boot();

        static::created(function ($expense) {
            $expense->project->increment('total_spent', $expense->amount);
        });

        static::updated(function ($expense) {
            $originalAmount = $expense->getOriginal('amount');
            $difference = $expense->amount - $originalAmount;
            $expense->project->increment('total_spent', $difference);
        });

        static::deleted(function ($expense) {
            $expense->project->decrement('total_spent', $expense->amount);
        });
    }
}