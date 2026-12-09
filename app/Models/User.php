<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $table = 'users';
    protected $primaryKey = 'id_user';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'nomor_telp',
        'kata_sandi',
        'peran',
        'status_akun',
        'stasiun_id',
        'otp_code',
        'email_verified_at',
    ];

    protected $hidden = [
        'kata_sandi',
        'remember_token',
        'otp_code',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getAuthPassword()
    {
        return $this->kata_sandi;
    }

    // Alias untuk kompatibilitas view operator/profile.blade.php
    public function getNoHpAttribute()
    {
        return $this->nomor_telp;
    }

    public function getRoleAttribute()
    {
        return $this->peran;
    }

    public function stasiun()
    {
        return $this->belongsTo(Stasiun::class, 'stasiun_id', 'id_stasiun');
    }

    public function kendaraans()
    {
        return $this->hasMany(Kendaraan::class, 'user_id', 'id_user');
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class, 'user_id', 'id_user');
    }

    public function chargingSessions()
    {
        return $this->hasMany(ChargingSession::class, 'id_user', 'id_user');
    }

    public function notificationLogs()
    {
        return $this->hasMany(NotificationLog::class, 'user_id', 'id_user');
    }
}