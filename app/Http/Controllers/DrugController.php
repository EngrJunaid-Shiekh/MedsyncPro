<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use Illuminate\Http\Request;
use Inertia\Inertia;

use App\Traits\LogsActivity;

class DrugController extends Controller
{
    use LogsActivity;
    public function index(Request $request)
    {
        $query = Drug::with('supplier')->withSum('batches as total_stock_sum', 'quantity');

        if ($request->has('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('brand', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('stock_status')) {
            $stockSubquery = '(SELECT COALESCE(SUM(quantity), 0) FROM inventory_items WHERE inventory_items.drug_id = drugs.id)';
            if ($request->stock_status === 'low') {
                $query->whereRaw("{$stockSubquery} <= drugs.reorder_level");
            } elseif ($request->stock_status === 'out') {
                $query->whereRaw("{$stockSubquery} <= 0");
            } elseif ($request->stock_status === 'in_stock') {
                $query->whereRaw("{$stockSubquery} > 0");
            }
        }

        $drugs = $query->orderBy('name')->paginate(10)->withQueryString();

        return Inertia::render('Drugs/Index', [
            'drugs' => $drugs,
            'suppliers' => \App\Models\Supplier::all(),
            'categories' => Drug::whereNotNull('category')->where('category', '!=', '')->distinct()->pluck('category')->toArray(),
            'filters' => $request->only(['search', 'category', 'supplier_id', 'stock_status']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:255',
            'strength' => 'required|string|max:255',
            'form' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'trade_price' => 'nullable|numeric|min:0',
            'sku' => 'required|string|max:255|unique:drugs',
            'category' => 'nullable|string|max:255',
            'unit_type' => 'required|string|max:255',
            'secondary_unit_type' => 'nullable|string|max:255',
            'secondary_conversion_factor' => 'nullable|integer|min:1',
            'base_unit_type' => 'required|string|max:255',
            'conversion_factor' => 'required|integer|min:1',
            'reorder_level' => 'required|integer|min:0',
            'supplier_id' => 'required|exists:suppliers,id',
        ], [], [
            'supplier_id' => 'supplier'
        ]);

        $data = $validated;
        $conversionFactor = $data['conversion_factor'] ?? 1;

        if ($request->price_type === 'pack' && $conversionFactor > 0) {
            $data['price'] = $data['price'] / $conversionFactor;
            $data['wholesale_price'] = ($data['wholesale_price'] ?? 0) / $conversionFactor;
            $data['trade_price'] = ($data['trade_price'] ?? 0) / $conversionFactor;
        }

        Drug::create($data);

        return redirect()->back()->with('success', 'Medication added successfully.');
    }

    public function update(Request $request, Drug $drug)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:255',
            'strength' => 'required|string|max:255',
            'form' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'trade_price' => 'nullable|numeric|min:0',
            'sku' => 'required|string|max:255|unique:drugs,sku,' . $drug->id,
            'category' => 'nullable|string|max:255',
            'unit_type' => 'required|string|max:255',
            'secondary_unit_type' => 'nullable|string|max:255',
            'secondary_conversion_factor' => 'nullable|integer|min:1',
            'base_unit_type' => 'required|string|max:255',
            'conversion_factor' => 'required|integer|min:1',
            'reorder_level' => 'required|integer|min:0',
            'supplier_id' => 'required|exists:suppliers,id',
        ], [], [
            'supplier_id' => 'supplier'
        ]);

        $data = $validated;
        $conversionFactor = $data['conversion_factor'] ?? 1;

        if ($request->price_type === 'pack' && $conversionFactor > 0) {
            $data['price'] = $data['price'] / $conversionFactor;
            $data['wholesale_price'] = ($data['wholesale_price'] ?? 0) / $conversionFactor;
            $data['trade_price'] = ($data['trade_price'] ?? 0) / $conversionFactor;
        }

        $oldValues = $drug->only(['price', 'wholesale_price', 'trade_price']);
        
        $drug->update($data);
        
        $newValues = $drug->only(['price', 'wholesale_price', 'trade_price']);
        
        if ($oldValues != $newValues) {
            $this->logActivity(
                'price_change', 
                "Price updated for {$drug->name}",
                $drug,
                $oldValues,
                $newValues
            );
        } else {
            $this->logActivity('drug_updated', "Details updated for {$drug->name}", $drug);
        }

        return redirect()->back()->with('success', 'Medication updated successfully.');
    }

    public function show(Drug $drug)
    {
        return redirect()->route('drugs.index', ['search' => $drug->name]);
    }

    public function destroy(Drug $drug)
    {
        $this->logActivity('drug_deleted', "Medication {$drug->name} was deleted.", $drug, $drug->toArray());
        $drug->delete();
        return redirect()->back()->with('success', 'Medication deleted successfully.');
    }

    public function export(Request $request, $format)
    {
        $query = Drug::with('supplier');

        if ($request->has('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('brand', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $drugs = $query->get();

        if ($format === 'csv') {
            $headers = [
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=medications_" . date('Y-m-d') . ".csv",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $columns = ['S.No', 'Name', 'Category', 'Brand', 'Strength', 'Form', 'SKU', 'Total Stock', 'Retail Price', 'Wholesale Price', 'Trade Price', 'Supplier'];

            $callback = function() use($drugs, $columns) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);

                $sn = 1;
                foreach ($drugs as $drug) {
                    fputcsv($file, [
                        $sn++,
                        $drug->name,
                        $drug->category ?: 'General',
                        $drug->brand,
                        $drug->strength,
                        $drug->form,
                        $drug->sku,
                        $drug->total_stock,
                        $drug->price,
                        $drug->wholesale_price,
                        $drug->trade_price,
                        $drug->supplier->name ?? 'N/A'
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        if ($format === 'pdf') {
            $settings = [
                'name' => \App\Models\Setting::get('pharmacy_name', 'MedSync PRO'),
                'address' => \App\Models\Setting::get('pharmacy_address', '123 Health Care Avenue, Medical District'),
                'phone' => \App\Models\Setting::get('pharmacy_phone', '+92 300 1234567'),
                'email' => \App\Models\Setting::get('pharmacy_email', 'billing@medsyncpro.clinic'),
                'footer' => \App\Models\Setting::get('invoice_footer', 'Thank you for choosing MedSync PRO.'),
                'logo' => \App\Models\Setting::get('pharmacy_logo'),
                'currency' => \App\Models\Setting::get('currency_symbol', 'PKR'),
            ];

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.drugs_pdf', compact('drugs', 'settings'));
            return $pdf->download('medications_' . date('Y-m-d') . '.pdf');
        }

        return back()->with('error', 'Invalid export format.');
    }

    public function downloadSample()
    {
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=medication_import_sample.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = [
            'Name', 'Category', 'Brand', 'Strength', 'Form', 'SKU', 
            'Retail_Price', 'Wholesale_Price', 'Trade_Price', 'Supplier_Name',
            'Unit_Type', 'Base_Unit_Type', 'Conversion_Factor', 'Reorder_Level'
        ];

        $callback = function() use($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            
            // Sample Record 1
            fputcsv($file, [
                'Panadol', 'General', 'GSK', '500mg', 'Tablet', 'SKU-PAN-500',
                '10', '8', '7', 'GSK Pakistan', 'Box', 'Packet', '10', '50'
            ]);

            // Sample Record 2
            fputcsv($file, [
                'Augmentin', 'Antibiotic', 'Getz Pharma', '625mg', 'Tablet', 'SKU-AUG-625',
                '150', '130', '120', 'Getz Pharma', 'Box', 'Packet', '6', '20'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt|max:5120', // Increased to 5MB for larger lists
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');
        
        // Skip header
        $header = fgetcsv($handle);
        
        $importedCount = 0;
        $errors = [];
        $rowNum = 1;

        \Illuminate\Support\Facades\DB::transaction(function() use ($handle, &$importedCount, &$errors, &$rowNum) {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                
                // Clean input and handle empty rows
                $row = array_map(function($val) {
                    return $val !== null ? trim($val) : '';
                }, $row);

                if (empty($row[0]) && empty($row[5])) {
                    continue; // Skip empty rows
                }

                if (count($row) < 14) {
                    $errors[] = "Row {$rowNum}: Invalid column count. Expected 14, got " . count($row);
                    continue;
                }

                $supplierName = $row[9] ?: 'Miscellaneous';
                $supplier = \App\Models\Supplier::firstOrCreate(
                    ['name' => $supplierName],
                    ['contact_person' => 'Created during import']
                );

                try {
                    Drug::updateOrCreate(
                        ['sku' => $row[5]],
                        [
                            'name' => $row[0],
                            'category' => $row[1] ?: 'General',
                            'brand' => $row[2] ?: 'Generic',
                            'strength' => $row[3],
                            'form' => $row[4],
                            'price' => floatval($row[6]),
                            'wholesale_price' => floatval($row[7]),
                            'trade_price' => floatval($row[8]),
                            'supplier_id' => $supplier->id,
                            'unit_type' => $row[10] ?: 'Box',
                            'base_unit_type' => $row[11] ?: 'Unit',
                            'conversion_factor' => intval($row[12]) ?: 1,
                            'reorder_level' => intval($row[13]) ?: 10,
                        ]
                    );
                    $importedCount++;
                } catch (\Exception $e) {
                    $errors[] = "Row {$rowNum}: Error saving record. " . $e->getMessage();
                }
            }
        });

        fclose($handle);

        if (count($errors) > 0) {
            return back()->with('success', "Imported {$importedCount} records. " . count($errors) . " errors occurred.")
                        ->with('errors', $errors);
        }

        return back()->with('success', "Successfully imported {$importedCount} medications.");
    }
}
