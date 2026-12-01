<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NilaiSumatif extends Model
{
    
    protected $fillable = ['tp_id', 'siswa_id', 'nilai'];

    protected function casts(): array
    {
        return ['nilai' => 'decimal:2'];
    }

    protected $table = 'nilai_sumatif';

    public function tp(): BelongsTo
    {
        return $this->belongsTo(TpLingkupMateri::class, 'tp_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
} 
