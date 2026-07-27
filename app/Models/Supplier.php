<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'company',
        'email',
        'phone',
        'whatsapp',
        'address',
        'payment_due',
        'status',
        'payment_terms',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'paymentable');
    }

    public function returns()
    {
        return $this->hasMany(ReturnPurchase::class);
    }

    public function totalDue(): float
    {
        return (float) $this->purchases()
            ->where('payment_status', '!=', 'paid')
            ->sum(\DB::raw('total - paid_amount'));
    }
}
