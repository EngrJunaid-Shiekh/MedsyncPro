<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\Invoice;
use App\Models\Patient;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->get('query');

        if (!$query) {
            return response()->json([]);
        }

        $results = [];

        // Search Drugs
        $drugs = Drug::where('name', 'like', "%{$query}%")
            ->orWhere('brand', 'like', "%{$query}%")
            ->orWhere('sku', 'like', "%{$query}%")
            ->limit(5)
            ->get()
            ->map(function ($drug) {
                return [
                    'category' => 'Medicines',
                    'title' => $drug->name,
                    'subtitle' => $drug->brand . ' (' . $drug->strength . ')',
                    'url' => route('drugs.index', ['search' => $drug->name]),
                    'icon' => 'Pill'
                ];
            });

        // Search Patients
        $patients = Patient::where('name', 'like', "%{$query}%")
            ->orWhere('phone', 'like', "%{$query}%")
            ->limit(5)
            ->get()
            ->map(function ($patient) {
                return [
                    'category' => 'Patients',
                    'title' => $patient->name,
                    'subtitle' => $patient->phone,
                    'url' => route('khata.show', $patient->id),
                    'icon' => 'Users'
                ];
            });

        // Search Invoices
        $invoices = Invoice::where('id', 'like', "%{$query}%")
            ->orWhereHas('patient', function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%");
            })
            ->with('patient')
            ->limit(5)
            ->get()
            ->map(function ($invoice) {
                return [
                    'category' => 'Invoices',
                    'title' => 'Invoice #' . $invoice->id,
                    'subtitle' => $invoice->patient->name . ' - PKR ' . number_format($invoice->amount, 2),
                    'url' => route('billing.show', $invoice->id),
                    'icon' => 'CreditCard'
                ];
            });

        return response()->json([
            'results' => $drugs->concat($patients)->concat($invoices)
        ]);
    }
}
