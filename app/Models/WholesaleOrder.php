<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WholesaleOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'wholesale_customer_id',
        'order_date',
        'total_amount',
        'tax_amount',
        'discount_amount',
        'status',
        'payment_status',
    ];

    protected $casts = [
        'order_date' => 'date',
    ];

    public function wholesaleCustomer()
    {
        return $this->belongsTo(WholesaleCustomer::class);
    }

    public function items()
    {
        return $this->hasMany(WholesaleOrderItem::class);
    }

    public function wholesalePayments()
    {
        return $this->hasMany(WholesalePayment::class);
    }
}
