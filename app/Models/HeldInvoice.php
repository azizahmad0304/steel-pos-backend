<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeldInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'held_by',
        'invoice_data',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'invoice_data' => 'json',
        ];
    }

    public function heldBy()
    {
        return $this->belongsTo(User::class, 'held_by');
    }
}
