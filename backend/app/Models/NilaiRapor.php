<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NilaiRapor extends Model
{
    
    protected $fillable = ['guru_mapel_kelas_id', 'siswa_id', 'rerata_sumatif', 'nilai_sas_snapshot', 'nilai_rapor', 'capaian_html', 'capaian_plain', 'capaian_mode', 'status', 'dihitung_pada'];

    protected function casts(): array
    {
        return ['rerata_sumatif' => 'decimal:2', 'nilai_sas_snapshot' => 'decimal:2', 'nilai_rapor' => 'decimal:2', 'dihitung_pada' => 'datetime'];
    }

    protected $table = 'nilai_rapor';

    public function guruMapelKelas(): BelongsTo
    {
        return $this->belongsTo(GuruMapelKelas::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
} 
