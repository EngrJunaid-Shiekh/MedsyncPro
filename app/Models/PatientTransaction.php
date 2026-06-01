<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'retail_sale_id',
        'amount',
        'type',
        'notes',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function retailSale()
    {
        return $this->belongsTo(RetailSale::class);
    }
}
