<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolarInquiry extends Model
{
    protected $fillable = ['full_name', 'phone', 'email', 'address', 'message', 'provider',
        'monthly_bill', 'provider_rate', 'estimate', 'appliances', 'status'];

    protected $casts = ['estimate' => 'array', 'appliances' => 'array',
        'monthly_bill' => 'decimal:2', 'provider_rate' => 'decimal:4'];
}
