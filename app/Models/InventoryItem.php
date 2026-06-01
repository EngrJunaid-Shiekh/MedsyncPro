<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    /** @use HasFactory<\Database\Factories\InventoryItemFactory> */
    use HasFactory;

    protected $fillable = [
        'drug_id',
        'quantity',
        'cost_price',
        'expiry_date',
        'batch_number',
        'location',
    ];

    protected $casts = [
        'expiry_date' => 'date',
    ];

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }
}
