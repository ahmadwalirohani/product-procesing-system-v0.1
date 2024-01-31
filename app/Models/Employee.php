<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;
    public static $table_name = 'employees';

    public function balancies(): HasMany
    {
        return $this->hasMany(EmployeeAccount::class, 'employee_id')->with('currency');
    }
}