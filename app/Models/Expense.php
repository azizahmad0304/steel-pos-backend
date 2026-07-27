<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'expense_number',
        'category',
        'amount',
        'expense_date',
        'description',
        'payment_method',
        'reference',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateExpenseNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $number = $last ? intval(substr($last->expense_number, 4)) + 1 : 1;
        return 'EXP-' . str_pad($number, 5, '0', STR_PAD_LEFT);
    }
}
