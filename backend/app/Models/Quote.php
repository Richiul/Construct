<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quote extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'quote_number',
        'status',
        'total_amount',
        'labor_cost',
        'material_cost',
        'profit_margin',
        'notes',
        'valid_until',
        'approved_at',
        'pdf_path',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'labor_cost' => 'decimal:2',
        'material_cost' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'valid_until' => 'date',
        'approved_at' => 'datetime',
    ];

    /**
     * Quote statuses
     */
    const STATUS_DRAFT = 'draft';
    const STATUS_SENT = 'sent';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_EXPIRED = 'expired';

    /**
     * Get the project this quote belongs to
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get all quote items
     */
    public function items()
    {
        return $this->hasMany(QuoteItem::class);
    }

    /**
     * Check if quote is expired
     */
    public function isExpired()
    {
        return $this->valid_until < now();
    }

    /**
     * Generate quote number
     */
    public static function generateQuoteNumber()
    {
        $lastQuote = self::latest('id')->first();
        $number = $lastQuote ? $lastQuote->id + 1 : 1;
        return 'QUO-' . date('Y') . '-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}