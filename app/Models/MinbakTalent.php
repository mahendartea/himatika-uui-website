<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MinbakTalent extends Model
{
    protected $table = 'minbak_talents';

    protected $fillable = [
        'student_name',
        'nim',
        'category',
        'specialty',
        'achievement',
        'status',
    ];
}