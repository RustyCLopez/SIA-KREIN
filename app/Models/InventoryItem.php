<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $fillable = ['sku','name','category','unit','quantity_on_hand','reorder_level','unit_cost'];
    protected $casts = ['unit_cost'=>'decimal:2'];
    public function reservations(): HasMany { return $this->hasMany(MaterialReservation::class); }
    public function getIsLowStockAttribute(): bool { return $this->quantity_on_hand <= $this->reorder_level; }
}
