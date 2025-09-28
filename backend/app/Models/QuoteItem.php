<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuoteItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'quote_id',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'total_price',
        'category',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    /**
     * Get the quote this item belongs to
     */
    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    /**
     * Calculate total price when quantity or unit_price changes
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($quoteItem) {
            $quoteItem->total_price = $quoteItem->quantity * $quoteItem->unit_price;
        });
    }
}