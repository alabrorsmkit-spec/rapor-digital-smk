<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Siswa extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'siswa';

    protected $fillable = [
        'nis', 'nisn', 'nama', 'jenis_kelamin',
        'tempat_lahir', 'tanggal_lahir', 'agama', 'alamat',
        'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu',
        'nama_wali', 'pekerjaan_wali', 'telepon_ortu',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
    ];

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'kelas_siswa')->withPivot('status')->withTimestamps();
    }

    public function nilaiSumatif(): HasMany
    {
        return $this->hasMany(NilaiSumatif::class);
    }

    public function nilaiSas(): HasMany
    {
        return $this->hasMany(NilaiSas::class);
    }

    public function nilaiRapor(): HasMany
    {
        return $this->hasMany(NilaiRapor::class);
    }
} 
