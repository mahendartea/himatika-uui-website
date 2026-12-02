<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    protected $fillable = ['uploaded_by', 'title', 'image_path', 'caption', 'event_date'];

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}