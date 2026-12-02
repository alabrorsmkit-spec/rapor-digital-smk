<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuruMapelKelas extends Model
{
    
    protected $table = 'guru_mapel_kelas';

    protected $fillable = ['guru_id', 'mapel_id', 'kelas_id', 'tahun_ajaran_id', 'semester', 'jam_per_minggu', 'bobot_sumatif', 'bobot_sas', 'status_kirim', 'dikirim_pada', 'dikirim_oleh', 'predikat_sangat_baik', 'predikat_baik', 'predikat_cukup'];

    protected function casts(): array
    {
        return ['dikirim_pada' => 'datetime', 'predikat_sangat_baik' => 'decimal:2', 'predikat_baik' => 'decimal:2', 'predikat_cukup' => 'decimal:2'];
    }

    /**
     * Ambang predikat efektif pengampu ini: nilai tersimpan,
     * atau bawaan 90/80/70 bila guru belum mengaturnya.
     *
     * @return array{sangat_baik: float, baik: float, cukup: float}
     */
    public function ambangPredikat(): array
    {
        return [
            'sangat_baik' => $this->predikat_sangat_baik !== null ? (float) $this->predikat_sangat_baik : 90.0,
            'baik' => $this->predikat_baik !== null ? (float) $this->predikat_baik : 80.0,
            'cukup' => $this->predikat_cukup !== null ? (float) $this->predikat_cukup : 70.0,
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function dikirimOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikirim_oleh');
    }

    public function tpLingkupMateri(): HasMany
    {
        return $this->hasMany(TpLingkupMateri::class)->orderBy('urutan');
    }

    public function nilaiSas(): HasMany
    {
        return $this->hasMany(NilaiSas::class);
    }

    public function nilaiRapor(): HasMany
    {
        return $this->hasMany(NilaiRapor::class);
    }

    public function pengingat(): HasMany
    {
        return $this->hasMany(Pengingat::class);
    }

    public function terkirim(): bool
    {
        return $this->status_kirim === 'terkirim';
    }
} 
