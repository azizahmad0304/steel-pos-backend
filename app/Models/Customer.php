<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'name',
        'company',
        'email',
        'phone',
        'whatsapp',
        'address',
        'city',
        'opening_balance',
        'current_balance',
        'credit_limit',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            if (empty($customer->customer_id)) {
                $customer->customer_id = self::generateCustomerId();
            }
        });
    }

    public static function generateCustomerId(): string
    {
        $lastCustomer = self::withTrashed()
            ->where('customer_id', 'like', 'CUST-%')
            ->orderByRaw("CAST(SUBSTRING(customer_id, 5) AS UNSIGNED) DESC")
            ->first();

        if ($lastCustomer && preg_match('/CUST-(\d+)/', $lastCustomer->customer_id, $m)) {
            $nextNum = (int) $m[1] + 1;
        } else {
            $nextNum = 1;
        }

        return 'CUST-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'paymentable');
    }

    public function returns()
    {
        return $this->hasMany(ReturnSale::class);
    }

    public function totalDue(): float
    {
        return (float) $this->sales()
            ->where('payment_status', '!=', 'paid')
            ->sum(\DB::raw('total - paid_amount'));
    }

    public function creditBalance(): float
    {
        return (float) $this->current_balance;
    }
}
