<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'drug_id',
        'quantity',
        'unit_cost',
        'batch_number',
        'expiry_date',
        'location',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }
}
