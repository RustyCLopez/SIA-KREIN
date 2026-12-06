<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    protected $fillable = ['full_name','email','phone','address','electric_provider','monthly_bill','status','notes'];
    protected $casts = ['monthly_bill' => 'decimal:2'];

    public function assessments(): HasMany { return $this->hasMany(SolarAssessment::class); }
    public function quotations(): HasMany { return $this->hasMany(Quotation::class); }
    public function jobOrders(): HasMany { return $this->hasMany(JobOrder::class); }
    public function solarInquiries(): HasMany { return $this->hasMany(SolarInquiry::class); }
    public function latestSolarInquiry(): HasOne
    {
        return $this->hasOne(SolarInquiry::class)->ofMany(['created_at' => 'max', 'id' => 'max']);
    }

    public function assessmentMonthlyBill(): ?string
    {
        $inquiryBill = $this->latestSolarInquiry?->monthly_bill;
        if ((float) $inquiryBill > 0) return $inquiryBill;

        return (float) $this->monthly_bill > 0 ? $this->monthly_bill : null;
    }
}
