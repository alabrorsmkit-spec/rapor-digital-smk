<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TpLingkupMateri extends Model
{
    
    protected $fillable = ['guru_mapel_kelas_id', 'urutan', 'ringkasan_html', 'ringkasan_plain', 'batas_ketercapaian'];

    protected function casts(): array
    {
        return ['batas_ketercapaian' => 'decimal:2'];
    }

    protected $table = 'tp_lingkup_materi';

    public function guruMapelKelas(): BelongsTo
    {
        return $this->belongsTo(GuruMapelKelas::class);
    }

    public function nilaiSumatif(): HasMany
    {
        return $this->hasMany(NilaiSumatif::class, 'tp_id');
    }
} 
