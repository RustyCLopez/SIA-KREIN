<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialReservation extends Model
{
    protected $fillable = ['job_order_id','inventory_item_id','quantity','status','reserved_at'];
    protected $casts = ['reserved_at'=>'datetime'];
    public function jobOrder(): BelongsTo { return $this->belongsTo(JobOrder::class); }
    public function item(): BelongsTo { return $this->belongsTo(InventoryItem::class, 'inventory_item_id'); }
}
