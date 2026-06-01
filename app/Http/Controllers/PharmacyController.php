<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PharmacyController extends Controller
{
    public function index(Request $request)
    {
        $query = Prescription::with(['patient', 'doctor', 'items.drug'])
            ->whereIn('status', ['pending', 'external']);

        if ($request->has('search')) {
            $query->whereHas('patient', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        } else {
            // Default to only showing pending internal ones to keep it clean
            $query->where('status', 'pending');
        }

        $prescriptions = $query->latest()->paginate(10)->withQueryString();

        return Inertia::render('Pharmacy/Index', [
            'prescriptions' => $prescriptions,
            'filters' => $request->only(['search']),
        ]);
    }

    public function cancel($id)
    {
        $prescription = Prescription::findOrFail($id);
        $prescription->update(['status' => 'cancelled']);

        return redirect()->route('pharmacy.index')->with('success', 'Prescription has been cancelled/voided.');
    }

    public function dispense($id)
    {
        $prescription = Prescription::with(['items.drug', 'encounter'])->findOrFail($id);
        $totalAmount = 0;

        foreach ($prescription->items as $item) {
            // Calculate total for invoice
            $totalAmount += ($item->drug->price * $item->quantity);

            // Correctly reduce inventory & Trigger Reorder Check
            (new \App\Services\InventoryService())->reduceStock($item->drug, $item->quantity);
        }

        // Create Invoice
        $invoice = \App\Models\Invoice::create([
            'patient_id' => $prescription->patient_id,
            'appointment_id' => $prescription->encounter?->appointment_id,
            'amount' => $totalAmount,
            'status' => 'pending',
            'type' => 'pharmacy',
            'due_date' => now(),
        ]);

        $prescription->update(['status' => 'dispensed']);

        return redirect()->route('pharmacy.index')->with([
            'success' => 'Medication dispensed and invoice generated.',
            'invoice_id' => $invoice->id
        ]);
    }
}
