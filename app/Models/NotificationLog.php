<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class NotificationLog extends Model
{
    protected $table = 'notification_log';

    protected $fillable = [
        'user_id',
        'judul',
        'pesan',
        'kategori',
        'url',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }

    public static function catat(
        $userId,
        string $judul,
        string $pesan,
        string $kategori = 'info',
        ?string $url = null
    ): ?self {
        if (empty($userId)) {
            return null;
        }

        try {
            if (!Schema::hasTable((new static)->getTable())) {
                return null;
            }

            return static::create([
                'user_id'  => $userId,
                'judul'    => $judul,
                'pesan'    => $pesan,
                'kategori' => in_array($kategori, ['success', 'info', 'warning', 'danger'], true) ? $kategori : 'info',
                'url'      => $url,
                'is_read'  => false,
            ]);
        } catch (\Throwable $e) {
            return null;
        }
    }
}