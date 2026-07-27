<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_id',
        'return_type',
        'product_id',
        'quantity',
        'unit_price',
        'tax_amount',
        'total',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function returnSale()
    {
        return $this->belongsTo(ReturnSale::class, 'return_id');
    }

    public function returnPurchase()
    {
        return $this->belongsTo(ReturnPurchase::class, 'return_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
