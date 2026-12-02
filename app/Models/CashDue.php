<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashDue extends Model
{
    protected $fillable = [
        'user_id',
        'verified_by',
        'month',
        'year',
        'amount',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}