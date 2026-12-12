<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HumasPartner extends Model
{
    protected $fillable = [
        'organization',
        'type',
        'pic_name',
        'contact',
        'status',
        'notes',
    ];
}