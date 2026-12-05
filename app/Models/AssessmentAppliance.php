<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentAppliance extends Model
{
    protected $fillable = ['solar_assessment_id','name','watts','quantity','hours_per_day','is_planned'];
    protected $casts = ['watts'=>'decimal:2','hours_per_day'=>'decimal:2','is_planned'=>'boolean'];
    public function assessment(): BelongsTo { return $this->belongsTo(SolarAssessment::class, 'solar_assessment_id'); }
    public function getDailyKwhAttribute(): float { return ((float)$this->watts * (int)$this->quantity * (float)$this->hours_per_day) / 1000; }
}
