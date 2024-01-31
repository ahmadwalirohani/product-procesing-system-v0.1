<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupLog extends Model
{
    use HasFactory;

    protected $casts = [
        'created_at' => 'datetime:Y-m-d'

    ];
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_user_id');
    }
}