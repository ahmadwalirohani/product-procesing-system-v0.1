<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;
    public static $table_name = 'customers';

    public function balancies(): HasMany
    {
        return $this->hasMany(CustomerAccount::class, 'customer_id')->with('currency');
    }

}