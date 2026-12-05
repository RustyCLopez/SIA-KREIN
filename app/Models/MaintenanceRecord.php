<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRecord extends Model
{
    protected $fillable = ['job_order_id','customer_id','service_date','issue_reported','action_taken','technician_name','next_service_date','status'];
    protected $casts = ['service_date'=>'date','next_service_date'=>'date'];
    public function jobOrder(): BelongsTo { return $this->belongsTo(JobOrder::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
}
