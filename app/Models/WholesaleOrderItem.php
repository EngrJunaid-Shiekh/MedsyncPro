<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WholesaleOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'wholesale_order_id',
        'drug_id',
        'quantity',
        'unit_price',
        'total_price',
    ];

    public function wholesaleOrder()
    {
        return $this->belongsTo(WholesaleOrder::class);
    }

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }
}
