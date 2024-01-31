<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemExport extends Model
{
    use HasFactory;

    public function setData(object|array $payload): self
    {
        $this->customer_id = $payload->customer;
        $this->created_user_id = auth()->user()->id;
        $this->branch = $payload->branch;
        $this->route = $payload->route;
        $this->port_no = $payload->port_no;
        $this->remarks = $payload->remarks;
        $this->export_no = $payload->export_no;
        $this->created_at = Carbon::createFromFormat('Y-m-d', $payload->date)->toDateTime();

        return $this;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->select(['id', 'name']);
    }

    public function scopeWithCustomer($query): void
    {
        $query->with('customer');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ItemExportDetails::class);
    }

    public function scopeWithItems($query, array $relations): void
    {
        $query->with([
            'details' => function ($query) use ($relations) {
                $query->with($relations);
            }
        ]);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ItemExportExpenses::class);
    }

    public function scopeWithExpenses($query): void
    {
        $query->with(['expenses' => fn($query) => $query->with(['currency', 'expense'])]);
    }
}
