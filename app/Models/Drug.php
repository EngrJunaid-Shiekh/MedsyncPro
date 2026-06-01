<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Drug extends Model
{
    /** @use HasFactory<\Database\Factories\DrugFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'brand',
        'strength',
        'form',
        'price',
        'wholesale_price',
        'trade_price',
        'unit_type',
        'secondary_unit_type',
        'secondary_conversion_factor',
        'base_unit_type',
        'conversion_factor',
        'sku',
        'barcode',
        'reorder_level',
        'supplier_id',
    ];

    protected $appends = ['total_stock', 'available_stock'];

    public function batches()
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function getTotalStockAttribute()
    {
        return $this->batches()->sum('quantity');
    }

    public function getAvailableStockAttribute()
    {
        return $this->batches()->where('expiry_date', '>', now())->sum('quantity');
    }

    public function purchaseOrderItems()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function wholesaleOrderItems()
    {
        return $this->hasMany(WholesaleOrderItem::class);
    }

    public function retailSaleItems()
    {
        return $this->hasMany(RetailSaleItem::class);
    }
}
