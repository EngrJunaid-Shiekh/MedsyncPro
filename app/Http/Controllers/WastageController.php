<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Wastage;
use App\Models\InventoryItem;
use App\Traits\LogsActivity;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class WastageController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $query = Wastage::with(['drug', 'user', 'inventoryItem', 'approver'])
            ->latest();

        // Search by drug name, brand, or batch number
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('drug', function ($dq) use ($request) {
                    $dq->where('name', 'like', "%{$request->search}%")
                      ->orWhere('brand', 'like', "%{$request->search}%");
                })->orWhereHas('inventoryItem', function ($iq) use ($request) {
                    $iq->where('batch_number', 'like', "%{$request->search}%");
                });
            });
        }

        // Filter by Status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter by Reason
        if ($request->reason) {
            $query->where('reason', $request->reason);
        }

        // Filter by Date Range
        if ($request->start_date) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->end_date) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $wastages = $query->paginate(10)->withQueryString();

        return Inertia::render('Inventory/Wastage', [
            'wastages' => $wastages,
            'filters' => $request->only(['status', 'search', 'reason', 'start_date', 'end_date']),
            'stats' => [
                'total_loss' => Wastage::where('status', 'approved')->sum(DB::raw('quantity * cost_price')),
                'pending_loss' => Wastage::where('status', 'pending')->sum(DB::raw('quantity * cost_price')),
                'total_items' => Wastage::where('status', 'approved')->sum('quantity'),
                'pending_count' => Wastage::where('status', 'pending')->count(),
                'by_reason' => Wastage::where('status', 'approved')
                    ->select('reason', DB::raw('count(*) as count'), DB::raw('sum(quantity * cost_price) as loss'))
                    ->groupBy('reason')
                    ->get(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity' => 'required|numeric|min:0.01',
            'reason' => 'required|string|in:expiry,damage,theft,error,other',
            'notes' => 'nullable|string',
        ]);

        $item = InventoryItem::findOrFail($validated['inventory_item_id']);

        if ($item->quantity < $validated['quantity']) {
            return back()->withErrors(['quantity' => "Cannot waste more than available stock."]);
        }

        $wastage = Wastage::create([
            'inventory_item_id' => $item->id,
            'drug_id' => $item->drug_id,
            'user_id' => auth()->id(),
            'quantity' => $validated['quantity'],
            'reason' => $validated['reason'],
            'cost_price' => $item->cost_price,
            'notes' => $validated['notes'],
            'status' => 'pending',
        ]);

        $this->logActivity(
            'inventory_wastage_requested',
            "Wastage request created for {$item->drug->name}. Quantity: {$validated['quantity']}. Status: Pending Approval.",
            $wastage
        );

        return back()->with('success', 'Wastage request submitted for approval.');
    }

    public function approve(Wastage $wastage)
    {
        if ($wastage->status !== 'pending') {
            return back()->with('error', 'Only pending wastage can be approved.');
        }

        return DB::transaction(function () use ($wastage) {
            $item = $wastage->inventoryItem;

            if ($item->quantity < $wastage->quantity) {
                return back()->with('error', 'Insufficient stock to finalize this wastage.');
            }

            $item->decrement('quantity', $wastage->quantity);
            $wastage->update([
                'status' => 'approved',
                'approved_by_id' => auth()->id(),
            ]);

            $this->logActivity(
                'inventory_wastage_approved',
                "Wastage approved for {$item->drug->name}. Quantity: {$wastage->quantity}.",
                $wastage,
                null,
                ['loss' => $wastage->quantity * $wastage->cost_price]
            );

            return back()->with('success', 'Wastage approved and inventory updated.');
        });
    }

    public function reject(Wastage $wastage)
    {
        if ($wastage->status !== 'pending') {
            return back()->with('error', 'Only pending wastage can be rejected.');
        }

        $wastage->update([
            'status' => 'rejected',
            'approved_by_id' => auth()->id(),
        ]);

        $this->logActivity(
            'inventory_wastage_rejected',
            "Wastage rejected for {$wastage->drug->name}. Quantity: {$wastage->quantity}.",
            $wastage
        );

        return back()->with('success', 'Wastage request rejected.');
    }
}
