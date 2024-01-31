<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Commissioner extends Model
{
    use HasFactory;
    public static $table_name = 'commissioners';

    public function balancies(): HasMany
    {
        return $this->hasMany(CommissionerAccount::class)->with('currency');
    }

}