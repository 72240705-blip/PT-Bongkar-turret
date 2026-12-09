<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuditLog extends Model
{
    protected $table = 'audit_log';
    protected $primaryKey = 'id_log';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'aktor_nama',
        'aktor_email',
        'aktor_role',
        'aksi',
        'modul',
        'target',
        'detail',
        'kategori',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public static function record(
        string $aksi,
        string $modul,
        ?string $target = null,
        ?string $detail = null,
        string $kategori = 'info'
    ): void {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = Auth::user();

        static::create([
            'user_id'     => $user->id_user ?? null,
            'aktor_nama'  => $user->nama_lengkap ?? 'Sistem Otomatis',
            'aktor_email' => $user->email ?? 'system@evchargehub.id',
            'aktor_role'  => $user->peran ?? 'Sistem',
            'aksi'        => $aksi,
            'modul'       => $modul,
            'target'      => $target,
            'detail'      => $detail,
            'kategori'    => $kategori,
            'ip_address'  => request()?->ip() ?? '127.0.0.1',
            'created_at'  => now(),
        ]);
    }
}