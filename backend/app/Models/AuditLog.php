<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuditLog extends Model
{
    
    protected $fillable = ['user_id', 'aksi', 'entitas', 'entitas_id', 'detail'];

    protected function casts(): array
    {
        return ['detail' => 'array'];
    }

    protected $table = 'audit_log';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
} 
