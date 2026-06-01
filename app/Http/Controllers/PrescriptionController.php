<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Drug;
use App\Models\Encounter;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PrescriptionController extends Controller
{
    public function create(Request $request)
    {
        $encounter = Encounter::with('patient')->findOrFail($request->encounter_id);
        
        return Inertia::render('Prescriptions/Form', [
            'encounter' => $encounter,
            'patient' => $encounter->patient,
            'drugs' => Drug::all(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'encounter_id' => 'required|exists:encounters,id',
            'patient_id' => 'required|exists:patients,id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.drug_id' => 'required|exists:drugs,id',
            'items.*.dosage' => 'required|string',
            'items.*.frequency' => 'required|string',
            'items.*.duration' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.instructions' => 'nullable|string',
            'pharmacy_destination' => 'required|in:internal,external',
        ]);

        $status = $validated['pharmacy_destination'] === 'internal' ? 'pending' : 'external';

        $prescription = Prescription::create([
            'encounter_id' => $validated['encounter_id'],
            'patient_id' => $validated['patient_id'],
            'doctor_id' => auth()->id(),
            'notes' => $validated['notes'],
            'status' => $status,
        ]);

        foreach ($validated['items'] as $item) {
            $prescription->items()->create([
                'drug_id' => $item['drug_id'],
                'dosage' => $item['dosage'],
                'frequency' => $item['frequency'],
                'duration' => $item['duration'],
                'quantity' => $item['quantity'],
                'notes' => $item['instructions'] ?? null,
            ]);
        }

        $message = $status === 'external' 
            ? 'Prescription saved for external fulfillment.' 
            : 'Prescription authored and sent to internal pharmacy.';

        return redirect()->route('appointments.index')->with('success', $message);
    }
}
