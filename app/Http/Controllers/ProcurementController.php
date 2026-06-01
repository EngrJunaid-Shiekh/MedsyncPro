<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\PurchaseOrder;
use App\Models\Drug;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProcurementController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseOrder::with('supplier');

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('id', 'like', '%' . $request->search . '%')
                  ->orWhereHas('supplier', function($sq) use ($request) {
                      $sq->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        return Inertia::render('Procurement/Index', [
            'purchaseOrders' => $query->latest()->paginate(10)->withQueryString(),
            'suppliers' => Supplier::all(),
            'drugs' => Drug::all(),
            'filters' => $request->only(['search', 'supplier_id', 'status', 'payment_status']),
            'stats' => [
                'pending_orders_count' => PurchaseOrder::where('status', 'pending')->count(),
                'total_orders_value' => PurchaseOrder::sum('total_amount'),
            ]
        ]);
    }

    public function suppliers(Request $request)
    {
        $query = Supplier::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('contact_person', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        return Inertia::render('Procurement/Suppliers', [
            'suppliers' => $query->latest()->paginate(10)->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
        ], [], [
            'name' => 'Supplier Name',
            'contact_person' => 'Contact Person',
            'email' => 'Email Address',
            'phone' => 'Phone Number',
            'address' => 'Residential Address',
        ]);

        Supplier::create($validated);

        return back()->with('success', 'Supplier created successfully.');
    }

    public function updateSupplier(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
        ], [], [
            'name' => 'Supplier Name',
            'contact_person' => 'Contact Person',
            'email' => 'Email Address',
            'phone' => 'Phone Number',
            'address' => 'Residential Address',
        ]);

        $supplier->update($validated);

        return back()->with('success', 'Supplier updated successfully.');
    }

    public function destroySupplier(Supplier $supplier)
    {
        // Check if supplier has any purchase orders
        if ($supplier->purchaseOrders()->exists()) {
            return back()->with('error', 'Cannot delete supplier with existing purchase orders.');
        }

        $supplier->delete();

        return back()->with('success', 'Supplier deleted successfully.');
    }

    public function storePurchaseOrder(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.drug_id' => 'required|exists:drugs,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.batch_number' => 'nullable|string',
            'items.*.expiry_date' => 'nullable|date',
            'items.*.location' => 'nullable|string',
        ], [], [
            'supplier_id' => 'supplier',
            'items.*.drug_id' => 'medication',
            'items.*.quantity' => 'quantity',
            'items.*.unit_cost' => 'cost/pk',
        ]);

        $purchaseOrder = PurchaseOrder::create([
            'supplier_id' => $request->supplier_id,
            'order_date' => $request->order_date,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'total_amount' => collect($request->items)->sum(fn($item) => $item['quantity'] * $item['unit_cost']),
        ]);

        foreach ($request->items as $item) {
            $purchaseOrder->items()->create($item);
        }

        // Send Email to Supplier
        if ($purchaseOrder->supplier->email) {
            \Illuminate\Support\Facades\Mail::to($purchaseOrder->supplier->email)->send(new \App\Mail\PurchaseOrderCreated($purchaseOrder));
        }

        return back()->with('success', 'Purchase order created successfully and email sent to supplier.');
    }

    public function markAsPaid(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->update(['payment_status' => 'paid']);
        return back()->with('success', 'Purchase order marked as paid.');
    }

    public function receive(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status === 'received') {
            return back()->with('error', 'Purchase order already received.');
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($purchaseOrder) {
            foreach ($purchaseOrder->items as $item) {
                $drug = $item->drug;
                $totalBaseUnits = $item->quantity * ($drug->conversion_factor ?? 1);

                // Add to inventory
                \App\Models\InventoryItem::create([
                    'drug_id' => $item->drug_id,
                    'quantity' => $totalBaseUnits,
                    'batch_number' => $item->batch_number ?? 'PO-' . $purchaseOrder->id,
                    'expiry_date' => $item->expiry_date ?? now()->addYear(),
                    'cost_price' => $item->unit_cost,
                    'location' => $item->location,
                ]);
            }

            $purchaseOrder->update(['status' => 'received']);

            // Send Confirmation Email to Supplier
            if ($purchaseOrder->supplier->email) {
                \Illuminate\Support\Facades\Mail::to($purchaseOrder->supplier->email)->send(new \App\Mail\PurchaseOrderReceived($purchaseOrder));
            }

            return back()->with('success', 'Purchase order items added to inventory and confirmation email sent.');
        });
    }
}
