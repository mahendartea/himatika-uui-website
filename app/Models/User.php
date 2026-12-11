<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // Hanya kolom profil aman yang boleh diisi massal; 'role', 'is_active', 'must_change_pass' dikunci!
    protected $fillable = [
        'nim',
        'division_id',
        'name',
        'email',
        'password',
        'jabatan_detail',
        'angkatan',
        'avatar',
        'is_public',
    ];

    protected $appends = [
        'photo_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'must_change_pass' => 'boolean',
        ];
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->avatar) {
                return null;
            }

            if (str_starts_with($this->avatar, 'http')) {
                return $this->avatar;
            }

            return Storage::disk('public')->url($this->avatar);
        });
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function workPrograms()
    {
        return $this->hasMany(WorkProgram::class, 'pic_user_id');
    }

    public function tasks()
    {
        return $this->hasMany(ProgramTask::class, 'assigned_to_user_id');
    }

    public function cashDues()
    {
        return $this->hasMany(CashDue::class);
    }

    public function attendances()
    {
        return $this->hasMany(MeetingAttendance::class);
    }

    // Helper untuk menentukan URL dashboard berdasarkan role
    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            'superadmin' => 'superadmin.dashboard',
            'kahim'      => 'kahim.dashboard',
            'wakahim'    => 'wakahim.dashboard',
            'sekben'     => 'sekben.dashboard',
            'kadiv'      => 'kadiv.dashboard',
            default      => 'anggota.dashboard',
        };
    }

    public function isKominfo(): bool
    {
        return $this->role === 'kadiv' && $this->division?->slug === 'kominfo';
    }
}