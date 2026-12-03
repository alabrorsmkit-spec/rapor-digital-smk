<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatatanWaliKelas extends Model
{
    
    protected $fillable = ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester', 'catatan_html', 'catatan_plain', 'kokurikuler_html', 'kokurikuler_plain', 'ditulis_oleh'];

    protected $table = 'catatan_wali_kelas';

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditulis_oleh');
    }
} 
