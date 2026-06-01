<?php

namespace App\Services;

use App\Models\RetailSale;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use App\Models\Setting;

class ReceiptService
{
    /**
     * Generate a PDF receipt for a retail sale and save it to storage.
     *
     * @param RetailSale $sale
     * @return string Path to the generated PDF
     */
    public function generateReceiptPdf(RetailSale $sale): string
    {
        $sale->load(['items.drug', 'patient', 'user']);
        
        $settings = [
            'name' => Setting::get('pharmacy_name', 'MedSync PRO'),
            'address' => Setting::get('pharmacy_address', '123 Health Care Avenue, Medical District'),
            'phone' => Setting::get('pharmacy_phone', '+92 300 1234567'),
            'footer' => Setting::get('invoice_footer', 'Thank you for choosing MedSync PRO Pharmacy.'),
            'logo' => Setting::get('pharmacy_logo'),
            'currency' => Setting::get('currency_symbol', 'PKR'),
        ];

        $pdf = Pdf::loadView('pdf.receipt', compact('sale', 'settings'));
        
        $filename = 'receipts/' . $sale->invoice_number . '.pdf';
        Storage::disk('public')->put($filename, $pdf->output());
        
        return Storage::disk('public')->path($filename);
    }
}
