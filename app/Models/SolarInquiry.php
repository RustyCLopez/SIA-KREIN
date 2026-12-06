<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolarInquiry extends Model
{
    protected $fillable = ['customer_id', 'full_name', 'phone', 'email', 'address', 'message', 'provider',
        'monthly_bill', 'provider_rate', 'system_type', 'estimate', 'appliances', 'status'];

    protected $casts = ['estimate' => 'array', 'appliances' => 'array',
        'monthly_bill' => 'decimal:2', 'provider_rate' => 'decimal:4'];

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
}
