<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\RetailSale;
use App\Models\RetailSaleItem;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use App\Services\ReceiptService;
use App\Services\WhatsAppService;
use App\Services\ThermalPrintService;
use App\Services\PrintAgentService;
use Illuminate\Support\Facades\Http;

use App\Traits\LogsActivity;

class RetailPOSController extends Controller
{
    use LogsActivity;
    public function index()
    {
        return Inertia::render('Pharmacy/POS', [
            'drugs' => Drug::with('batches')->get(),
            'stripeKey' => env('STRIPE_KEY'),
        ]);
    }

    public function searchPatients(Request $request)
    {
        $search = $request->query('q');
        if (!$search || strlen($search) < 2) {
            return response()->json(['patients' => []]);
        }

        $patients = \App\Models\Patient::where('name', 'like', "%{$search}%")
            ->orWhere('phone', 'like', "%{$search}%")
            ->limit(10)
            ->get();

        return response()->json(['patients' => $patients]);
    }

    public function quickRegister(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:patients,phone',
        ]);

        $patient = \App\Models\Patient::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'credit_limit' => 5000, // Default limit for new khata customers
            'current_balance' => 0,
        ]);

        return response()->json([
            'success' => true,
            'patient' => $patient
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'nullable|exists:patients,id',
            'items' => 'required|array|min:1',
            'items.*.drug_id' => 'required|exists:drugs,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.sale_unit' => 'nullable|string',
            'items.*.sale_unit_qty' => 'nullable|numeric',
            'subtotal' => 'required|numeric',
            'tax' => 'nullable|numeric',
            'discount' => 'nullable|numeric',
            'total_amount' => 'required|numeric',
            'amount_paid' => $request->payment_method === 'khata' ? 'required|numeric' : 'required|numeric|min:' . $request->total_amount,
            'payment_method' => 'required|string|in:cash,card,easypaisa,jazzcash,digital,khata',
            'notes' => 'nullable|string',
            'send_whatsapp' => 'nullable|boolean',
            'whatsapp_number' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated) {
            $sale = RetailSale::create([
                'invoice_number' => 'INV-' . strtoupper(Str::random(8)),
                'user_id' => auth()->id(),
                'patient_id' => $validated['patient_id'],
                'subtotal' => $validated['subtotal'],
                'tax' => $validated['tax'] ?? 0,
                'discount' => $validated['discount'] ?? 0,
                'total_amount' => $validated['total_amount'],
                'amount_paid' => $validated['amount_paid'],
                'change_amount' => max(0, $validated['amount_paid'] - $validated['total_amount']),
                'payment_method' => $validated['payment_method'],
                'status' => $validated['payment_method'] === 'khata' ? 'credit' : 'completed',
                'notes' => $validated['notes'],
            ]);

            // Handle Khata (Credit) Payment
            if ($validated['payment_method'] === 'khata') {
                if (!$validated['patient_id']) {
                    throw new \Exception("Patient must be selected for Khata payments.");
                }

                $patient = \App\Models\Patient::findOrFail($validated['patient_id']);
                
                // Enforce credit limit
                if ($patient->credit_limit > 0 && ($patient->current_balance + $validated['total_amount']) > $patient->credit_limit) {
                    throw new \Exception("Credit limit exceeded for this customer.");
                }

                // Create credit transaction
                \App\Models\PatientTransaction::create([
                    'patient_id' => $patient->id,
                    'retail_sale_id' => $sale->id,
                    'amount' => $validated['total_amount'],
                    'type' => 'credit',
                    'notes' => 'POS Sale via Khata: ' . $sale->invoice_number,
                ]);

                // Increment patient balance
                $patient->increment('current_balance', $validated['total_amount']);
            }

            foreach ($validated['items'] as $item) {
                $drug = Drug::find($item['drug_id']);
                RetailSaleItem::create([
                    'retail_sale_id' => $sale->id,
                    'drug_id' => $item['drug_id'],
                    'quantity' => $item['quantity'],
                    'sale_unit' => $item['sale_unit'] ?? ($drug->base_unit_type ?: 'Unit'),
                    'sale_unit_qty' => $item['sale_unit_qty'] ?? $item['quantity'],
                    'unit_price' => $drug->price,
                    'subtotal' => $drug->price * $item['quantity'],
                ]);

                // Reduce Inventory & Trigger Reorder Check
                (new \App\Services\InventoryService())->reduceStock($drug, $item['quantity']);
            }

            // Create global invoice record for billing/reports
            \App\Models\Invoice::create([
                'patient_id' => $validated['patient_id'],
                'retail_sale_id' => $sale->id,
                'amount' => $validated['total_amount'],
                'status' => $validated['payment_method'] === 'khata' ? 'unpaid' : 'paid',
                'type' => 'pharmacy',
                'due_date' => now(),
            ]);

            // WhatsApp Receipt Logic
            $whatsappNumber = $validated['whatsapp_number'] ?? ($sale->patient ? $sale->patient->phone : null);
            
            if ($whatsappNumber && ($validated['send_whatsapp'] ?? false)) {
                try {
                    $receiptService = new ReceiptService();
                    $whatsappService = new WhatsAppService();

                    $pdfPath = $receiptService->generateReceiptPdf($sale);
                    $whatsappService->sendReceipt($whatsappNumber, $pdfPath, "Receipt_{$sale->invoice_number}.pdf");
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('WhatsApp/PDF Error: ' . $e->getMessage());
                    // Don't fail the whole transaction if WhatsApp fails
                }
            }

            $this->logActivity(
                'pos_sale_completed', 
                "POS sale completed. Invoice: {$sale->invoice_number}. Total: " . number_format($sale->total_amount, 2),
                $sale,
                null,
                ['payment_method' => $sale->payment_method]
            );

            return back()->with([
                'success' => 'Sale completed successfully!',
                'sale_id' => $sale->id,
            ]);
        });
    }

    public function show(RetailSale $sale)
    {
        return Inertia::render('Pharmacy/Receipt', [
            'sale' => $sale->load(['items.drug', 'patient', 'user']),
        ]);
    }

    public function createPaymentIntent(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        Stripe::setApiKey(env('STRIPE_SECRET'));

        try {
            // Stripe minimum for PKR is roughly 150 PKR. 
            $amountInCents = round($request->amount * 100);

            $paymentIntent = PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => 'pkr',
                'payment_method_types' => ['card'],
            ]);

            return response()->json([
                'clientSecret' => $paymentIntent->client_secret,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function printDirect(RetailSale $sale)
    {
        $printerService = new ThermalPrintService();
        $printerName = \App\Models\Setting::get('default_printer');

        // Auto-detect if not configured
        if (!$printerName) {
            $printerName = $printerService->getSystemDefaultPrinter();
        }

        if (!$printerName) {
            return response()->json(['success' => false, 'message' => 'No printer detected on this system.'], 400);
        }

        if (!$printerService->isPrinterOnline($printerName)) {
            return response()->json(['success' => false, 'message' => "Printer is not connected or offline."], 400);
        }

        try {
            $printerService->printReceipt($sale, $printerName);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            \Log::error("Direct Print Error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => "Printing failed: " . $e->getMessage()], 500);
        }
    }
    public function getPrintData(RetailSale $sale)
    {
        return response()->json((new PrintAgentService())->getRetailSaleData($sale));
    }

    public function printViaAgent(RetailSale $sale)
    {
        $agentService = new PrintAgentService();
        $result = $agentService->printRetailSale($sale);
        
        return response()->json($result);
    }

    public function testPrint()
    {
        try {
            $sale = RetailSale::latest()->first();
            if (!$sale) {
                 return response()->json(['success' => false, 'message' => 'No sales found to test with.'], 404);
            }
            $service = new ThermalPrintService();
            $service->printReceipt($sale->load(['items.drug', 'patient', 'user']));
            
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false, 
                'message' => 'Controller Test Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Format sale data for the local print agent.
     */
    private function formatSaleForPrinting(RetailSale $sale)
    {
        $sale->load(['items.drug', 'patient', 'user']);
        
        $logo = \App\Models\Setting::get('pharmacy_logo');
        $logoUrl = $logo ? asset('storage/' . $logo) : null;

        return [
            'success' => true,
            'brand_meta' => [
                'name' => \App\Models\Setting::get('pharmacy_name', 'MEDSYNC PRO'),
                'logo_url' => $logoUrl,
                'address' => \App\Models\Setting::get('pharmacy_address', 'VILLAGE SOWKAI P/O RISALPUR TEH/DISTT MARDAN'),
                'phone' => \App\Models\Setting::get('pharmacy_phone', '03172296768'),
                'currency' => \App\Models\Setting::get('currency_symbol', 'PKR')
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
            'footer_note' => \App\Models\Setting::get('invoice_footer', 'THANK YOU FOR CHOOSING MEDSYNC PRO!')
        ];
    }
}
