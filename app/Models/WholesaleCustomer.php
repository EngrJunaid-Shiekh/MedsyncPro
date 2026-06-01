<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WholesaleCustomer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'tax_id',
        'license_number',
        'license_expiry_date',
        'type',
        'credit_terms',
        'discount_percentage',
        'status',
        'credit_limit',
        'current_balance',
    ];

    public function wholesaleOrders()
    {
        return $this->hasMany(WholesaleOrder::class);
    }

    public function wholesalePayments()
    {
        return $this->hasMany(WholesalePayment::class);
    }

    public function recalculateBalance()
    {
        $totalOrders = $this->wholesaleOrders()->sum('total_amount');
        $totalPayments = $this->wholesalePayments()->sum('amount');
        
        $this->current_balance = $totalOrders - $totalPayments;
        $this->save();
        
        return $this->current_balance;
    }

    public function getLedgerData()
    {
        $orders = $this->wholesaleOrders()->latest()->get();
        $payments = $this->wholesalePayments()->latest()->get();

        $combined = [];
        foreach ($orders as $o) {
            $combined[] = [
                'ref' => "#WS-{$o->id}",
                'date' => $o->order_date,
                'type' => 'Order',
                'debit' => $o->total_amount,
                'credit' => null
            ];
        }
        foreach ($payments as $p) {
            $combined[] = [
                'ref' => "#PAY-{$p->id}",
                'date' => $p->payment_date,
                'type' => 'Payment',
                'debit' => null,
                'credit' => $p->amount,
                'order_id' => $p->wholesale_order_id,
            ];
        }

        usort($combined, fn($a, $b) => $b['date'] <=> $a['date']);
        return $combined;
    }
}
