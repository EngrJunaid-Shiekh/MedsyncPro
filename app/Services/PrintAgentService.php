<?php

namespace App\Services;

use App\Models\RetailSale;
use App\Models\WholesaleOrder;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PrintAgentService
{
    /**
     * Send retail sale data to the local print agent.
     */
    public function printRetailSale(RetailSale $sale)
    {
        $data = $this->formatRetailSale($sale);
        return $this->sendToAgent($data, "Retail Sale: {$sale->invoice_number}");
    }

    /**
     * Send wholesale order data to the local print agent.
     */
    public function printWholesaleOrder(WholesaleOrder $order)
    {
        $data = $this->formatWholesaleOrder($order);
        return $this->sendToAgent($data, "Wholesale Order: #{$order->id}");
    }

    /**
     * Get the formatted data for a retail sale.
     */
    public function getRetailSaleData(RetailSale $sale)
    {
        return $this->formatRetailSale($sale);
    }

    /**
     * Get the formatted data for a wholesale order.
     */
    public function getWholesaleOrderData(WholesaleOrder $order)
    {
        return $this->formatWholesaleOrder($order);
    }

    /**
     * Generic method to send data to the print agent.
     */
    private function sendToAgent(array $data, string $context)
    {
        $url = Setting::get('print_agent_url', 'http://127.0.0.1:8765/print');
        
        try {
            $response = Http::timeout(3)->post($url, $data);
            
            if ($response->successful()) {
                Log::info("Print data sent successfully to agent for {$context}");
                return ['success' => true];
            }
            
            Log::warning("Print agent returned error for {$context}: " . $response->body());
            return ['success' => false, 'message' => 'Printer agent error.'];
        } catch (\Exception $e) {
            Log::error("Failed to connect to print agent at {$url} for {$context}: " . $e->getMessage());
            return ['success' => false, 'message' => 'Could not connect to local print agent.'];
        }
    }

    /**
     * Format retail sale for printing.
     */
    public function formatRetailSale(RetailSale $sale)
    {
        $sale->load(['items.drug', 'patient', 'user']);
        
        $logo = Setting::get('pharmacy_logo');
        $logoUrl = $logo ? asset('storage/' . $logo) : null;

        return [
            'type' => 'retail',
            'brand_meta' => [
                'name' => Setting::get('pharmacy_name', 'MEDSYNC PRO'),
                'logo_url' => $logoUrl,
                'address' => Setting::get('pharmacy_address', 'VILLAGE SOWKAI P/O RISALPUR TEH/DISTT MARDAN'),
                'phone' => Setting::get('pharmacy_phone', '03172296768'),
                'currency' => Setting::get('currency_symbol', 'PKR')
            ],
            'sale' => [
                'invoice_number' => $sale->invoice_number,
                'barcode_value' => $sale->invoice_number,
                'date' => $sale->created_at->format('d/m/Y g:i A'),
                'customer' => $sale->patient ? $sale->patient->name : 'WALK-IN',
                'pharmacist' => $sale->user ? $sale->user->name : 'ADMIN USER',
                'payment_method' => $sale->payment_method,
                'items' => $sale->items->map(function($item) {
                    return [
                        'description' => $item->drug ? $item->drug->name : 'UNKNOWN ITEM',
                        'form' => $item->drug ? $item->drug->form : '',
                        'quantity' => $item->sale_unit_qty ?: $item->quantity,
                        'unit' => $item->sale_unit ?: 'Unit',
                        'unit_price' => $item->unit_price,
                        'subtotal' => $item->subtotal
                    ];
                }),
                'totals' => [
                    'subtotal' => $sale->subtotal,
                    'tax' => $sale->tax,
                    'discount' => $sale->discount,
                    'grand_total' => $sale->total_amount
                ]
            ],
            'footer_note' => Setting::get('invoice_footer', 'THANK YOU FOR CHOOSING MEDSYNC PRO!')
        ];
    }

    /**
     * Format wholesale order for printing.
     */
    public function formatWholesaleOrder(WholesaleOrder $order)
    {
        $order->load(['items.drug', 'wholesaleCustomer']);
        
        $logo = Setting::get('pharmacy_logo');
        $logoUrl = $logo ? asset('storage/' . $logo) : null;

        return [
            'type' => 'wholesale',
            'brand_meta' => [
                'name' => Setting::get('pharmacy_name', 'MEDSYNC PRO'),
                'logo_url' => $logoUrl,
                'address' => Setting::get('pharmacy_address', 'VILLAGE SOWKAI P/O RISALPUR TEH/DISTT MARDAN'),
                'phone' => Setting::get('pharmacy_phone', '03172296768'),
                'currency' => Setting::get('currency_symbol', 'PKR')
            ],
            'sale' => [
                'invoice_number' => "WHO-{$order->id}",
                'barcode_value' => "WHO-{$order->id}",
                'date' => $order->created_at->format('d/m/Y g:i A'),
                'customer' => $order->wholesaleCustomer ? $order->wholesaleCustomer->name : 'N/A',
                'pharmacist' => 'WHOLESALE DEPT',
                'payment_method' => 'Credit/Invoice',
                'items' => $order->items->map(function($item) {
                    return [
                        'description' => $item->drug ? $item->drug->name : 'UNKNOWN ITEM',
                        'form' => $item->drug ? $item->drug->form : '',
                        'quantity' => $item->quantity,
                        'unit' => 'Unit',
                        'unit_price' => $item->unit_price,
                        'subtotal' => $item->total_price
                    ];
                }),
                'totals' => [
                    'subtotal' => $order->total_amount,
                    'tax' => 0,
                    'discount' => 0,
                    'grand_total' => $order->total_amount
                ]
            ],
            'footer_note' => Setting::get('invoice_footer', 'THANK YOU FOR YOUR WHOLESALE PARTNERSHIP!')
        ];
    }
}
