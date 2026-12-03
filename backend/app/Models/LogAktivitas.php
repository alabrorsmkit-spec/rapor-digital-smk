<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    public $timestamps = false;

    protected $fillable = [
        'user_id', 'username', 'nama', 'peran', 'aktivitas', 'berhasil', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'berhasil' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Catat satu aktivitas; kegagalan mencatat tidak boleh mengganggu proses utama. */
    public static function catat(?User $user, string $username, string $aktivitas, bool $berhasil, ?string $ip): void
    {
        try {
            static::create([
                'user_id' => $user?->id,
                'username' => $username,
                'nama' => $user?->name,
                'peran' => $user ? implode(', ', $user->roleNames()) : null,
                'aktivitas' => $aktivitas,
                'berhasil' => $berhasil,
                'ip_address' => $ip,
            ]);
        } catch (\Throwable) {
            // abaikan — log tidak boleh memblokir login
        }
    }
}
