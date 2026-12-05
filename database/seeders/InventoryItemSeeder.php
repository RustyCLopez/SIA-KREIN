<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\InventoryItem;
class InventoryItemSeeder extends Seeder {
 public function run(): void {
  $items=[
   ['sku'=>'PANEL-550','name'=>'Solar Panel 550W','category'=>'Solar Panel','unit'=>'pcs','quantity_on_hand'=>30,'reorder_level'=>10,'unit_cost'=>6500],
   ['sku'=>'INV-5KW','name'=>'Hybrid Inverter 5kW','category'=>'Inverter','unit'=>'pcs','quantity_on_hand'=>5,'reorder_level'=>2,'unit_cost'=>28000],
   ['sku'=>'BAT-5KWH','name'=>'Lithium Battery 5kWh','category'=>'Battery','unit'=>'pcs','quantity_on_hand'=>8,'reorder_level'=>3,'unit_cost'=>45000],
   ['sku'=>'PVC-6MM','name'=>'PV Cable 6mm','category'=>'Cable','unit'=>'meters','quantity_on_hand'=>500,'reorder_level'=>100,'unit_cost'=>45],
   ['sku'=>'RAIL-MNT','name'=>'Mounting Rail','category'=>'Mounting','unit'=>'pcs','quantity_on_hand'=>80,'reorder_level'=>20,'unit_cost'=>350],
   ['sku'=>'MC4-PAIR','name'=>'MC4 Connector Pair','category'=>'Connector','unit'=>'pair','quantity_on_hand'=>60,'reorder_level'=>20,'unit_cost'=>90],
  ];
  foreach($items as $item) InventoryItem::updateOrCreate(['sku'=>$item['sku']],$item);
 }
}
