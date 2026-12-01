<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot peran pengguna (Bab 2 & 4.1): satu user bisa punya banyak peran
 * sekaligus — admin | guru | wali_kelas.
 */
class UserRole extends Model
{
    protected $table = 'user_roles';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $fillable = ['user_id', 'role'];

    public const ADMIN = 'admin';

    public const GURU = 'guru';

    public const WALI_KELAS = 'wali_kelas';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
