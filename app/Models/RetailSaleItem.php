<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetailSaleItem extends Model
{
    protected $fillable = [
        'retail_sale_id',
        'drug_id',
        'quantity',
        'sale_unit',
        'sale_unit_qty',
        'unit_price',
        'subtotal',
    ];

    public function retailSale()
    {
        return $this->belongsTo(RetailSale::class);
    }

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }
}
