<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Traits\LogsActivity;

class InventoryController extends Controller
{
    use LogsActivity;
    public function index(Request $request)
    {
        $query = \App\Models\InventoryItem::with('drug');

        if ($request->filled('search')) {
            $query->whereHas('drug', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('brand', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'low_stock' => $query->where('quantity', '>', 0)->where('quantity', '<', 20),
                'out_of_stock' => $query->where('quantity', 0),
                'in_stock' => $query->where('quantity', '>=', 20),
                'near_expiry' => $query->where('expiry_date', '<=', now()->addMonths(3))->where('expiry_date', '>', now()),
                'expired' => $query->where('expiry_date', '<', now()),
                default => null
            };
        }

        if ($request->filled('location')) {
            $query->where('location', $request->location);
        }

        $items = $query->latest()->paginate(10)->withQueryString();
        $drugs = \App\Models\Drug::orderBy('name')->get();

        $locations = \App\Models\InventoryItem::whereNotNull('location')
            ->where('location', '!=', '')
            ->distinct()
            ->pluck('location');

        // Calculate Stats
        $stats = [
            'total_products' => \App\Models\Drug::count(),
            'low_stock' => \App\Models\InventoryItem::where('quantity', '>', 0)->where('quantity', '<', 20)->count(),
            'near_expiry' => \App\Models\InventoryItem::where('expiry_date', '<=', now()->addMonths(3))->where('expiry_date', '>', now())->count(),
            'fast_moving' => 0, // Placeholder for now
        ];

        return \Inertia\Inertia::render('Inventory/Index', [
            'items' => $items,
            'drugs' => $drugs,
            'stats' => $stats,
            'locations' => $locations,
            'filters' => $request->only(['search', 'status', 'location']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'drug_id' => 'required|exists:drugs,id',
            'quantity' => 'required|integer|min:0',
            'expiry_date' => 'required|date',
            'batch_number' => 'required|string|max:50',
            'location' => 'nullable|string|max:100',
        ]);

        $data = $validated;
        
        if ($request->input_type === 'pack') {
            $drug = \App\Models\Drug::find($validated['drug_id']);
            $data['quantity'] = $validated['quantity'] * ($drug->conversion_factor ?? 1);
        }

        \App\Models\InventoryItem::create($data);

        return redirect()->back()->with('success', 'Stock batch added successfully.');
    }

    public function update(Request $request, \App\Models\InventoryItem $inventory)
    {
        $validated = $request->validate([
            'drug_id' => 'required|exists:drugs,id',
            'quantity' => 'required|integer|min:0',
            'expiry_date' => 'required|date',
            'batch_number' => 'required|string|max:50',
            'location' => 'nullable|string|max:100',
        ]);

        $data = $validated;
        
        if ($request->input_type === 'pack') {
            $drug = \App\Models\Drug::find($validated['drug_id']);
            $data['quantity'] = $validated['quantity'] * ($drug->conversion_factor ?? 1);
        }

        $oldQuantity = $inventory->quantity;
        
        $inventory->update($data);
        
        if ($oldQuantity != $inventory->quantity) {
            $drugName = $inventory->drug->name ?? 'Unknown Medication';
            $this->logActivity(
                'stock_adjustment', 
                "Stock adjusted for {$drugName} ({$inventory->batch_number})",
                $inventory,
                ['quantity' => $oldQuantity],
                ['quantity' => $inventory->quantity]
            );
        } else {
            $this->logActivity('inventory_updated', "Inventory details updated for batch {$inventory->batch_number}", $inventory);
        }

        return redirect()->back()->with('success', 'Stock batch updated successfully.');
    }
}
