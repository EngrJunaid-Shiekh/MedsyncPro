<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    /** @use HasFactory<\Database\Factories\InvoiceFactory> */
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'appointment_id',
        'retail_sale_id',
        'amount',
        'status',
        'type',
        'due_date',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function retailSale()
    {
        return $this->belongsTo(RetailSale::class);
    }
}
