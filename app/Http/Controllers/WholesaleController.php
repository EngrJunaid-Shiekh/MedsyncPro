<?php

namespace App\Http\Controllers;

use App\Models\WholesaleCustomer;
use App\Models\WholesaleOrder;
use App\Models\WholesalePayment;
use App\Models\Drug;
use App\Services\PrintAgentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class WholesaleController extends Controller
{
    public function index(Request $request)
    {
        $query = WholesaleOrder::with('wholesaleCustomer');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('id', 'like', '%' . $request->search . '%')
                    ->orWhereHas('wholesaleCustomer', function ($sq) use ($request) {
                        $sq->where('name', 'like', '%' . $request->search . '%');
                    });
            });
        }

        if ($request->filled('wholesale_customer_id')) {
            $query->where('wholesale_customer_id', $request->wholesale_customer_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        return Inertia::render('Wholesale/Index', [
            'orders' => $query->latest()->get(),
            'customers' => WholesaleCustomer::all(),
            'drugs' => Drug::all(),
            'filters' => $request->only(['search', 'wholesale_customer_id', 'status', 'payment_status']),
        ]);
    }

    public function showOrder($id)
    {
        $order = WholesaleOrder::with(['wholesaleCustomer', 'items.drug'])->findOrFail($id);
        
        return Inertia::render('Wholesale/Orders/Show', [
            'order' => $order
        ]);
    }

    public function downloadOrder($id)
    {
        $order = WholesaleOrder::with(['wholesaleCustomer', 'items.drug'])->findOrFail($id);
        
        $settings = [
            'name' => \App\Models\Setting::get('pharmacy_name', 'MedSync PRO'),
            'address' => \App\Models\Setting::get('pharmacy_address', '123 Health Care Avenue, Medical District'),
            'phone' => \App\Models\Setting::get('pharmacy_phone', '+92 300 1234567'),
            'email' => \App\Models\Setting::get('pharmacy_email', 'billing@medsyncpro.clinic'),
            'footer' => \App\Models\Setting::get('invoice_footer', 'Thank you for choosing MedSync PRO.'),
            'logo' => \App\Models\Setting::get('pharmacy_logo'),
            'currency' => \App\Models\Setting::get('currency_symbol', 'PKR'),
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('wholesale.order_pdf', compact('order', 'settings'));
        
        return $pdf->download('Wholesale-Order-' . $order->id . '.pdf');
    }

    public function storeOrder(Request $request)
    {
        $request->validate([
            'wholesale_customer_id' => 'required|exists:wholesale_customers,id',
            'items' => 'required|array|min:1',
            'items.*.drug_id' => 'required|exists:drugs,id',
            'items.*.quantity' => 'required|integer|min:1',
        ], [], [
            'wholesale_customer_id' => 'customer',
            'items.*.drug_id' => 'medication',
            'items.*.quantity' => 'quantity'
        ]);

        $customer = WholesaleCustomer::find($request->wholesale_customer_id);
        
        $totalAmount = 0;
        $orderItems = [];

        foreach ($request->items as $item) {
            $drug = Drug::find($item['drug_id']);
            $price = $drug->wholesale_price ?? $drug->price;
            $lineTotal = $price * $item['quantity'];
            
            $totalAmount += $lineTotal;
            $orderItems[] = [
                'drug_id' => $drug->id,
                'quantity' => $item['quantity'],
                'unit_price' => $price,
                'total_price' => $lineTotal,
            ];
        }

        // 1. Credit Limit Locking
        if ($customer->credit_limit > 0 && ($customer->current_balance + $totalAmount) > $customer->credit_limit) {
            return back()->with('error', 'Credit Limit Exceeded! Current: ' . $customer->current_balance . ', Order: ' . $totalAmount . ', Limit: ' . $customer->credit_limit);
        }

        DB::beginTransaction();
        try {
            // 2. Reduce Inventory
            foreach ($request->items as $item) {
                $drug = Drug::find($item['drug_id']);
                $totalBaseUnits = $item['quantity'] * ($drug->conversion_factor ?? 1);
                (new \App\Services\InventoryService())->reduceStock($drug, $totalBaseUnits);
            }

            // 3. Create Order
            $order = WholesaleOrder::create([
                'wholesale_customer_id' => $customer->id,
                'order_date' => now(),
                'total_amount' => $totalAmount,
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            $order->items()->createMany($orderItems);

            // 4. Update Customer Balance
            $customer->increment('current_balance', $totalAmount);

            DB::commit();
            return back()->with('success', 'Wholesale order created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Order failed: ' . $e->getMessage());
        }
    }

    public function recordPayment(Request $request)
    {
        $request->validate([
            'wholesale_customer_id' => 'required|exists:wholesale_customers,id',
            'wholesale_order_id' => 'nullable|exists:wholesale_orders,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'reference_number' => 'nullable|string',
            'notes' => 'nullable|string',
        ], [], [
            'wholesale_customer_id' => 'customer',
            'wholesale_order_id' => 'order'
        ]);

        DB::beginTransaction();
        try {
            $customer = WholesaleCustomer::findOrFail($request->wholesale_customer_id);
            $payment = WholesalePayment::create($request->all());
            $customer->decrement('current_balance', $request->amount);

            if ($request->wholesale_order_id) {
                $order = WholesaleOrder::findOrFail($request->wholesale_order_id);
                
                // Calculate total paid for this order
                $totalPaid = WholesalePayment::where('wholesale_order_id', $order->id)->sum('amount');
                
                if ($totalPaid >= $order->total_amount) {
                    $order->update([
                        'payment_status' => 'paid',
                        'status' => 'completed'
                    ]);
                } elseif ($totalPaid > 0) {
                    $order->update([
                        'payment_status' => 'partial'
                    ]);
                }
            }

            DB::commit();
            return back()->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Payment failed: ' . $e->getMessage());
        }
    }

    public function markOrderAsPaid(WholesaleOrder $order)
    {
        if ($order->payment_status === 'paid') {
            return back()->with('info', 'Order is already paid.');
        }

        DB::beginTransaction();
        try {
            $customer = $order->wholesaleCustomer;
            
            // Record the payment
            WholesalePayment::create([
                'wholesale_customer_id' => $customer->id,
                'wholesale_order_id' => $order->id,
                'amount' => $order->total_amount,
                'payment_date' => now(),
                'payment_method' => 'Cash', // Default
                'notes' => 'Full payment for Order #' . $order->id,
            ]);

            $order->update([
                'payment_status' => 'paid',
                'status' => 'completed'
            ]);

            $customer->decrement('current_balance', $order->total_amount);

            DB::commit();
            return back()->with('success', 'Order marked as paid.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Action failed: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        try {
            WholesaleCustomer::create($validated);
            return redirect()->route('wholesale.index')->with('success', 'Customer added successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Could not save customer: ' . $e->getMessage());
        }
    }

    public function getPrintData(WholesaleOrder $order)
    {
        return response()->json((new PrintAgentService())->getWholesaleOrderData($order));
    }

    public function printOrder(WholesaleOrder $order)
    {
        $agentService = new PrintAgentService();
        $result = $agentService->printWholesaleOrder($order);
        
        return response()->json($result);
    }
}
