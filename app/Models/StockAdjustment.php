<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'adjusted_by',
        'type',
        'quantity',
        'previous_quantity',
        'new_quantity',
        'reason',
        'reference_type',
        'reference_id',
        'date',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'previous_quantity' => 'decimal:2',
            'new_quantity' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function adjustedBy()
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
