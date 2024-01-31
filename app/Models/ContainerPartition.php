<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContainerPartition extends Model
{
    use HasFactory;

    public function share_holder(): BelongsTo
    {
        return $this->belongsTo(ShareHolder::class)->select(['id', 'name as sname']);
    }
}