<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuruMapelKelas extends Model
{
    
    protected $table = 'guru_mapel_kelas';

    protected $fillable = ['guru_id', 'mapel_id', 'kelas_id', 'tahun_ajaran_id', 'semester', 'jam_per_minggu', 'bobot_sumatif', 'bobot_sas', 'status_kirim', 'dikirim_pada', 'dikirim_oleh'];

    protected function casts(): array
    {
        return ['dikirim_pada' => 'datetime'];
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
