<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramTask extends Model
{
    protected $fillable = [
        'work_program_id',
        'assigned_by_user_id',
        'assigned_to_user_id',
        'category_label',
        'task_name',
        'notes',
        'deadline',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
        ];
    }

    public function workProgram()
    {
        return $this->belongsTo(WorkProgram::class);
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }
}