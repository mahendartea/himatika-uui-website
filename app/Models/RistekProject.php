<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RistekProject extends Model
{
    protected $fillable = [
        'title',
        'creator_name',
        'creator_nim',
        'category',
        'repo_url',
        'demo_url',
        'description',
        'status',
    ];
}