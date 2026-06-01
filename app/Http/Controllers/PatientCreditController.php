<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PatientCreditController extends Controller
{
    public function index()
    {
        return Inertia::render('Khata/Index', [
            'patients' => Patient::where('credit_limit', '>', 0)
                ->orWhere('current_balance', '>', 0)
                ->with(['transactions' => function($query) {
                    $query->latest()->limit(5);
                }])
                ->get(),
            'allPatients' => Patient::select('id', 'name', 'phone', 'current_balance', 'credit_limit')->get(),
        ]);
    }

    public function storePayment(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ], [], [
            'patient_id' => 'customer'
        ]);

        return DB::transaction(function () use ($validated) {
            $patient = Patient::findOrFail($validated['patient_id']);
            
            // Create payment transaction
            PatientTransaction::create([
                'patient_id' => $patient->id,
                'amount' => $validated['amount'],
                'type' => 'payment',
                'notes' => $validated['notes'] ?? 'Khata payment',
            ]);

            // Deduction from current balance
            $patient->decrement('current_balance', $validated['amount']);

            return redirect()->back()->with('success', 'Payment recorded successfully.');
        });
    }

    public function updateLimit(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'credit_limit' => 'required|numeric|min:0',
        ]);

        $patient->update(['credit_limit' => $validated['credit_limit']]);

        return redirect()->back()->with('success', 'Credit limit updated successfully.');
    }

    public function show(Patient $patient)
    {
        return Inertia::render('Khata/Show', [
            'patient' => $patient->load(['transactions.retailSale', 'retailSales']),
        ]);
    }
}
