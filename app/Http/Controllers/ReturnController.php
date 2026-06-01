<?php

namespace App\Http\Controllers;

use App\Models\RetailSale;
use App\Models\WholesaleOrder;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

use App\Traits\LogsActivity;

class ReturnController extends Controller
{
    use LogsActivity;
    public function index()
    {
        return Inertia::render('Returns/Index', [
            'returns' => SaleReturn::with(['user', 'retailSale', 'wholesaleOrder'])->latest()->paginate(10),
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->get('query');
        if (!$query) return back();

        $retailSale = RetailSale::with(['items.drug', 'patient'])
            ->where('invoice_number', $query)
            ->first();

        $wholesaleOrder = WholesaleOrder::with(['items.drug', 'wholesaleCustomer'])
            ->where('id', str_replace('#PO-', '', $query)) // Simulating a search for wholesale too
            ->first();

        return response()->json([
            'retailSale' => $retailSale,
            'wholesaleOrder' => $wholesaleOrder,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'retail_sale_id' => 'nullable|exists:retail_sales,id',
            'wholesale_order_id' => 'nullable|exists:wholesale_orders,id',
            'reason' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.drug_id' => 'required|exists:drugs,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $totalRefund = collect($validated['items'])->sum(fn($item) => $item['quantity'] * $item['unit_price']);

            $saleReturn = SaleReturn::create([
                'return_number' => 'RET-' . strtoupper(uniqid()),
                'retail_sale_id' => $validated['retail_sale_id'],
                'wholesale_order_id' => $validated['wholesale_order_id'],
                'user_id' => $request->user()->id,
                'total_refund_amount' => $totalRefund,
                'reason' => $validated['reason'],
                'status' => 'completed',
            ]);

            $inventoryService = new InventoryService();

            foreach ($validated['items'] as $item) {
                $saleReturn->items()->create([
                    'drug_id' => $item['drug_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['quantity'] * $item['unit_price'],
                ]);

                // Restock inventory
                $drug = \App\Models\Drug::find($item['drug_id']);
                $inventoryService->restock($drug, $item['quantity']);
            }

            $this->logActivity(
                'refund_processed', 
                "Refund processed for return {$saleReturn->return_number}. Amount: " . number_format($totalRefund, 2),
                $saleReturn,
                null,
                $validated
            );

            return redirect()->route('returns.index')->with('success', 'Return processed successfully. Inventory restocked.');
        });
    }
}
