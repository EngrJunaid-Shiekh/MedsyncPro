<?php

namespace App\Http\Controllers;

use App\Models\WholesaleCustomer;
use App\Models\WholesaleOrder;
use App\Mail\WholesaleStatementMail;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Artisan;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use App\Services\WhatsAppService;

class WholesaleCustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = WholesaleCustomer::withCount('wholesaleOrders');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('contact_person', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return Inertia::render('Wholesale/Customers/Index', [
            'customers' => $query->latest()->get(),
            'filters' => $request->only(['search', 'type', 'status']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:255',
            'address' => 'required|string',
            'tax_id' => 'nullable|string|max:255',
            'license_number' => 'required|string|max:255',
            'license_expiry_date' => 'required|date',
            'type' => 'required|string',
            'credit_terms' => 'required|string',
            'discount_percentage' => 'required|numeric|min:0|max:100',
            'credit_limit' => 'required|numeric|min:0',
        ], [], [
            'name' => 'Pharmacy / Hospital Name',
            'contact_person' => 'Person Name',
            'email' => 'Email Address',
            'phone' => 'Phone Number',
            'address' => 'Business Address',
            'license_number' => 'Drug License #',
            'license_expiry_date' => 'License Expiry',
        ]);

        WholesaleCustomer::create($validated);

        return redirect()->route('wholesale.customers.index')->with('success', 'Client created successfully.');
    }

    public function show(WholesaleCustomer $wholesaleCustomer)
    {
        return Inertia::render('Wholesale/Customers/Show', [
            'customer' => $wholesaleCustomer,
            'orders' => WholesaleOrder::where('wholesale_customer_id', $wholesaleCustomer->id)
                ->latest()
                ->get(),
            'payments' => $wholesaleCustomer->wholesalePayments()->latest()->get(),
            'stats' => [
                'total_orders' => WholesaleOrder::where('wholesale_customer_id', $wholesaleCustomer->id)->count(),
                'total_spent' => WholesaleOrder::where('wholesale_customer_id', $wholesaleCustomer->id)->sum('total_amount'),
                'pending_balance' => $wholesaleCustomer->current_balance,
            ]
        ]);
    }

    public function update(Request $request, WholesaleCustomer $wholesaleCustomer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:255',
            'address' => 'required|string',
            'tax_id' => 'nullable|string|max:255',
            'license_number' => 'required|string|max:255',
            'license_expiry_date' => 'required|date',
            'type' => 'required|string',
            'credit_terms' => 'required|string',
            'discount_percentage' => 'required|numeric|min:0|max:100',
            'credit_limit' => 'required|numeric|min:0',
            'status' => 'required|string',
        ], [], [
            'name' => 'Pharmacy / Hospital Name',
            'contact_person' => 'Person Name',
            'email' => 'Email Address',
            'phone' => 'Phone Number',
            'address' => 'Business Address',
            'license_number' => 'Drug License #',
            'license_expiry_date' => 'License Expiry',
        ]);

        $wholesaleCustomer->update($validated);

        return back()->with('success', 'Client updated successfully.');
    }

    public function destroy(WholesaleCustomer $wholesaleCustomer)
    {
        $wholesaleCustomer->delete();
        return redirect()->route('wholesale.customers.index')->with('success', 'Client deleted successfully.');
    }

    public function syncBalance(WholesaleCustomer $wholesaleCustomer)
    {
        $newBalance = $wholesaleCustomer->recalculateBalance();
        return back()->with('success', "Balance recalculated. Current: " . number_format($newBalance, 2));
    }

    public function sendStatement(WholesaleCustomer $wholesaleCustomer)
    {
        if (!$wholesaleCustomer->email) {
            return back()->with('error', 'Client has no email address configured.');
        }

        try {
            $exitCode = Artisan::call('wholesale:send-reminders', [
                '--customer' => $wholesaleCustomer->id
            ]);

            if ($exitCode !== 0) {
                return back()->with('error', 'Email command failed. Please check system logs.');
            }
        } catch (\Exception $e) {
            \Log::error("Email Statement Exception: " . $e->getMessage());
            return back()->with('error', 'System error while sending email: ' . $e->getMessage());
        }

        return back()->with('success', 'Outstanding statement has been emailed to ' . $wholesaleCustomer->email);
    }

    public function sendWhatsAppStatement(WholesaleCustomer $wholesaleCustomer)
    {
        if (!$wholesaleCustomer->phone) {
            return back()->with('error', 'Client has no phone number configured.');
        }

        $currency = Setting::get('currency_symbol', 'PKR');
        $ledger = $wholesaleCustomer->getLedgerData();
        
        $settings = [
            'name' => Setting::get('pharmacy_name', 'MedSync PRO'),
            'address' => Setting::get('pharmacy_address', '123 Health Care Avenue, Medical District'),
            'phone' => Setting::get('pharmacy_phone', '+92 300 1234567'),
            'footer' => Setting::get('invoice_footer', 'Thank you for choosing MedSync PRO.'),
            'logo' => Setting::get('pharmacy_logo'),
            'currency' => $currency,
        ];

        $pdf = Pdf::loadView('pdf.wholesale-statement', [
            'customer' => $wholesaleCustomer,
            'ledger' => $ledger,
            'currency' => $currency,
            'settings' => $settings
        ]);

        $dirname = 'statements';
        if (!Storage::disk('public')->exists($dirname)) {
            Storage::disk('public')->makeDirectory($dirname);
        }

        $filename = $dirname . '/' . $wholesaleCustomer->id . '_' . time() . '.pdf';
        Storage::disk('public')->put($filename, $pdf->output());
        $pdfPath = Storage::disk('public')->path($filename);

        $whatsappService = new WhatsAppService();
        $sent = $whatsappService->sendReceipt($wholesaleCustomer->phone, $pdfPath, "Statement_{$wholesaleCustomer->name}.pdf");

        if (!$sent) {
            return back()->with('error', 'Failed to send WhatsApp message. Check logs or verify token.');
        }

        return back()->with('success', 'Outstanding statement has been sent via WhatsApp to ' . $wholesaleCustomer->phone);
    }
}
