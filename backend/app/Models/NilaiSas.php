<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NilaiSas extends Model
{
    
    protected $fillable = ['guru_mapel_kelas_id', 'siswa_id', 'nilai'];

    protected function casts(): array
    {
        return ['nilai' => 'decimal:2'];
    }

    protected $table = 'nilai_sas';

    public function guruMapelKelas(): BelongsTo
    {
        return $this->belongsTo(GuruMapelKelas::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
} 
