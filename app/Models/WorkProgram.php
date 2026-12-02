<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkProgram extends Model
{
    // 'status', 'approved_by', 'approval_note' tidak masuk fillable agar tidak bisa di-bypass Kadiv saat update form
    protected $fillable = [
        'division_id',
        'pic_user_id',
        'title',
        'description',
        'target_date',
        'progress',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',
            'progress' => 'integer',
        ];
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function pic()
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function tasks()
    {
        return $this->hasMany(ProgramTask::class);
    }
}