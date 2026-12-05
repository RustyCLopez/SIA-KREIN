<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobOrder extends Model
{
    protected $fillable = ['quotation_id','customer_id','job_number','site_address','system_kw','status','current_stage_order','scheduled_at','materials_reserved_at','completed_at'];
    protected $casts = ['system_kw'=>'decimal:2','current_stage_order'=>'integer','scheduled_at'=>'datetime','materials_reserved_at'=>'datetime','completed_at'=>'datetime'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function quotation(): BelongsTo { return $this->belongsTo(Quotation::class); }
    public function stages(): HasMany { return $this->hasMany(JobOrderStage::class)->orderBy('stage_order'); }
    public function reservations(): HasMany { return $this->hasMany(MaterialReservation::class); }
}
