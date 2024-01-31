<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consignee extends Model
{
    use HasFactory;
    public static $table_name = 'consignees';

    public function balancies(): HasMany
    {
        return $this->hasMany(ConsigneeAccount::class)->with('currency');
    }

}