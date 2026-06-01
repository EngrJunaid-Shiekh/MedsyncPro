<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class ExpiryController extends Controller
{
    public function index(Request $request)
    {
        $now = Carbon::now();
        
        $query = function() use ($request) {
            $q = InventoryItem::with('drug')->where('quantity', '>', 0);
            
            if ($request->filled('search')) {
                $q->whereHas('drug', function ($dq) use ($request) {
                    $dq->where('name', 'like', '%' . $request->search . '%')
                      ->orWhere('brand', 'like', '%' . $request->search . '%');
                });
            }
            
            if ($request->filled('location')) {
                $q->where('location', $request->location);
            }
            
            return $q;
        };
        
        $expiring30 = $query()
            ->whereBetween('expiry_date', [$now, $now->copy()->addDays(30)])
            ->orderBy('expiry_date', 'asc')
            ->get();

        $expiring60 = $query()
            ->whereBetween('expiry_date', [$now->copy()->addDays(31), $now->copy()->addDays(60)])
            ->orderBy('expiry_date', 'asc')
            ->get();

        $expiring90 = $query()
            ->whereBetween('expiry_date', [$now->copy()->addDays(61), $now->copy()->addDays(90)])
            ->orderBy('expiry_date', 'asc')
            ->get();

        $expired = $query()
            ->where('expiry_date', '<', $now)
            ->orderBy('expiry_date', 'desc')
            ->get();

        $locations = InventoryItem::whereNotNull('location')
            ->where('location', '!=', '')
            ->distinct()
            ->pluck('location');

        return Inertia::render('Inventory/Expiry', [
            'expiring30' => $expiring30,
            'expiring60' => $expiring60,
            'expiring90' => $expiring90,
            'expired' => $expired,
            'locations' => $locations,
            'filters' => $request->only(['search', 'location']),
        ]);
    }

    public function discard(InventoryItem $item)
    {
        // Set quantity to 0 and record as wastage (optional enhancement)
        $item->update(['quantity' => 0]);
        return back()->with('success', 'Item marked as discarded.');
    }
}
