<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengingat extends Model
{
    
    protected $table = 'pengingat';

    protected $fillable = ['guru_mapel_kelas_id', 'dari_user_id', 'ke_guru_id', 'pesan', 'kanal'];

    public function guruMapelKelas(): BelongsTo
    {
        return $this->belongsTo(GuruMapelKelas::class);
    }

    public function dariUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dari_user_id');
    }

    public function keGuru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'ke_guru_id');
    }
} 
