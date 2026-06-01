<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_number',
        'retail_sale_id',
        'wholesale_order_id',
        'user_id',
        'total_refund_amount',
        'reason',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function retailSale()
    {
        return $this->belongsTo(RetailSale::class);
    }

    public function wholesaleOrder()
    {
        return $this->belongsTo(WholesaleOrder::class);
    }

    public function items()
    {
        return $this->hasMany(SaleReturnItem::class);
    }
}
