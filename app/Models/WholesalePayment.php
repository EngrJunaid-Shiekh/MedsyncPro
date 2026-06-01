<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WholesalePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'wholesale_customer_id',
        'wholesale_order_id',
        'amount',
        'payment_date',
        'payment_method',
        'reference_number',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
    ];


    public function wholesaleCustomer()
    {
        return $this->belongsTo(WholesaleCustomer::class);
    }

    public function wholesaleOrder()
    {
        return $this->belongsTo(WholesaleOrder::class);
    }
}
