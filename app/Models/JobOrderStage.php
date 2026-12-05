<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobOrderStage extends Model
{
    protected $fillable = ['job_order_id','stage_name','stage_order','status','notes','completed_at'];
    protected $casts = ['completed_at'=>'datetime'];
    public function jobOrder(): BelongsTo { return $this->belongsTo(JobOrder::class); }
}
