<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemInfo extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'company_email',
        'company_address',
        'company_phone',
        'sale_no',
        'payment_no',
        'purchase_no',
        'company_logo'
    ];
}