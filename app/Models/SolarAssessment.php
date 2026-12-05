<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SolarAssessment extends Model
{
    protected $fillable = [
        'customer_id',
        'bill_status',
        'monthly_bill',
        'bill_kwh',
        'provider_rate',
        'request_type',
        'utility_connected',
        'backup_required',
        'system_type',
        'daily_kwh',
        'recommended_kw',
        'battery_kwh',
        'estimated_monthly_savings',
        'estimated_system_cost',
        'estimated_battery_cost',
        'estimated_total_cost',
        'payback_years',
        'assumptions',
        'bill_file_path',
        'status',
    ];

    protected $casts = [
        'assumptions' => 'array',
        'monthly_bill' => 'decimal:2',
        'bill_kwh' => 'decimal:2',
        'provider_rate' => 'decimal:4',
        'daily_kwh' => 'decimal:2',
        'recommended_kw' => 'decimal:2',
        'battery_kwh' => 'decimal:2',
        'estimated_monthly_savings' => 'decimal:2',
        'estimated_system_cost' => 'decimal:2',
        'estimated_battery_cost' => 'decimal:2',
        'estimated_total_cost' => 'decimal:2',
        'payback_years' => 'decimal:2',
        'utility_connected' => 'boolean',
        'backup_required' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function appliances(): HasMany
    {
        return $this->hasMany(AssessmentAppliance::class);
    }

    public function quotation(): HasOne
    {
        return $this->hasOne(Quotation::class);
    }
}
