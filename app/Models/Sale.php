<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'sale_date',
        'subtotal',
        'cutting_charges',
        'loading_charges',
        'discount_type',
        'discount_value',
        'tax_rate',
        'tax_amount',
        'total',
        'paid_amount',
        'due_amount',
        'payment_type',
        'notes',
        'status',
        'is_hold',
        'held_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'cutting_charges' => 'decimal:2',
            'loading_charges' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
            'sale_date' => 'date',
            'is_hold' => 'boolean',
        ];
    }

    public static function generateInvoiceNumber(): string
    {
        $prefix = 'INV-';
        $datePrefix = now()->format('Ym');
        $lastSale = static::where('invoice_number', 'like', "{$prefix}{$datePrefix}%")
            ->orderByDesc('invoice_number')
            ->first();

        if ($lastSale) {
            $lastSequence = (int) substr($lastSale->invoice_number, -4);
            $nextSequence = $lastSequence + 1;
        } else {
            $nextSequence = 1;
        }

        return $prefix . $datePrefix . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'paymentable');
    }

    public function returns()
    {
        return $this->hasMany(ReturnSale::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function calculateTotal(): void
    {
        $this->subtotal = $this->items->sum(function ($item) {
            return $item->quantity * $item->unit_price;
        });

        $this->tax_amount = $this->items->sum('tax_amount');
        $this->total = $this->subtotal + $this->tax_amount - $this->discount_amount;

        $this->save();
    }

    public function isReturnable(): bool
    {
        return $this->status !== 'returned' && $this->items()->exists();
    }
}
