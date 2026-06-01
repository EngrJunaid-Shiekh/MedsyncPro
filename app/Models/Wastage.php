<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wastage extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'drug_id',
        'user_id',
        'quantity',
        'reason',
        'cost_price',
        'notes',
        'status',
        'approved_by_id',
    ];

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
