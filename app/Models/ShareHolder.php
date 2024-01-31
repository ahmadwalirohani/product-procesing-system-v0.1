<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShareHolder extends Model
{
    use HasFactory;
    public static $table_name = 'share_holders';

    public function balancies(): HasMany
    {
        return $this->hasMany(ShareHolderAccount::class)->with('currency');
    }
}