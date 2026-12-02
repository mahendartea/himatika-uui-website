<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuggestionBox extends Model
{
    protected $fillable = ['sender_name', 'sender_nim', 'category', 'message', 'is_read', 'reply'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }
}