<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Division extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'logo'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function workPrograms()
    {
        return $this->hasMany(WorkProgram::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }
}