<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quotation extends Model
{
    protected $fillable = ['customer_id','solar_assessment_id','quotation_number','system_cost','battery_cost','other_cost','total_amount','valid_until','status','decision_notes','approved_at'];
    protected $casts = ['system_cost'=>'decimal:2','battery_cost'=>'decimal:2','other_cost'=>'decimal:2','total_amount'=>'decimal:2','valid_until'=>'date','approved_at'=>'datetime'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function assessment(): BelongsTo { return $this->belongsTo(SolarAssessment::class, 'solar_assessment_id'); }
    public function jobOrder(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(JobOrder::class); }
}
