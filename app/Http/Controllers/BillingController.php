<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Traits\LogsActivity;

class BillingController extends Controller
{
    use LogsActivity;
    public function index(Request $request)
    {
        $query = \App\Models\Invoice::with('patient');

        if ($request->filled('search')) {
            $query->whereHas('patient', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $invoices = $query->latest()->paginate(10)->withQueryString();

        return \Inertia\Inertia::render('Billing/Index', [
            'invoices' => $invoices,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function show($id)
    {
        $invoice = \App\Models\Invoice::with(['patient', 'appointment.encounter.prescription.items.drug', 'retailSale.items.drug'])->findOrFail($id);
        
        return \Inertia\Inertia::render('Billing/Show', [
            'invoice' => $invoice
        ]);
    }

    public function markAsPaid($id)
    {
        $invoice = \App\Models\Invoice::findOrFail($id);
        $invoice->update(['status' => 'paid']);

        return redirect()->route('billing.index')->with('success', 'Invoice marked as paid.');
    }

    public function download($id)
    {
        $invoice = \App\Models\Invoice::with(['patient', 'appointment.encounter.prescription.items.drug', 'retailSale.items.drug'])->findOrFail($id);
        
        $settings = [
            'name' => \App\Models\Setting::get('pharmacy_name', 'MedSync PRO'),
            'address' => \App\Models\Setting::get('pharmacy_address', '123 Health Care Avenue, Medical District'),
            'phone' => \App\Models\Setting::get('pharmacy_phone', '+92 300 1234567'),
            'email' => \App\Models\Setting::get('pharmacy_email', 'billing@medsyncpro.clinic'),
            'footer' => \App\Models\Setting::get('invoice_footer', 'Thank you for choosing MedSync PRO.'),
            'logo' => \App\Models\Setting::get('pharmacy_logo'),
            'currency' => \App\Models\Setting::get('currency_symbol', 'PKR'),
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('billing.invoice_pdf', compact('invoice', 'settings'));
        
        return $pdf->download('Invoice-' . $invoice->id . '.pdf');
    }

    public function destroy($id)
    {
        $invoice = \App\Models\Invoice::findOrFail($id);
        
        $this->logActivity(
            'invoice_deleted', 
            "Invoice #{$invoice->id} for amount {$invoice->amount} was deleted.",
            $invoice,
            $invoice->toArray()
        );

        $invoice->delete();

        return redirect()->route('billing.index')->with('success', 'Invoice deleted successfully.');
    }
}
