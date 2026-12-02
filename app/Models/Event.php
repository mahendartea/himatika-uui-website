<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'division_id',
        'title',
        'slug',
        'description',
        'event_date',
        'location',
        'banner',
        'registration_link',
        'status',
    ];

    protected function casts(): array
    {
        return ['event_date' => 'datetime'];
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }
}