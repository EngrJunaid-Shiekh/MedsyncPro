<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\RetailSale;
use App\Models\PurchaseOrder;
use App\Models\InventoryItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $range = $request->get('range', '30days');
        $data = $this->getReportData($range);

        return \Inertia\Inertia::render('Reports/Index', array_merge($data, [
            'filters' => [
                'range' => $range
            ]
        ]));
    }

    public function exportPdf(Request $request)
    {
        $range = $request->get('range', '30days');
        $data = $this->getReportData($range);
        
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf', array_merge($data, [
            'range' => $range,
            'date' => date('Y-m-d H:i:s')
        ]));

        return $pdf->download('pharmacy_report_' . date('Y-m-d') . '.pdf');
    }

    private function getReportData($range)
    {
        switch ($range) {
            case '7days':
                $start = Carbon::now()->subDays(7)->startOfDay();
                break;
            case '90days':
                $start = Carbon::now()->subDays(90)->startOfDay();
                break;
            case 'year':
                $start = Carbon::now()->startOfYear();
                break;
            case '30days':
            default:
                $start = Carbon::now()->subDays(30)->startOfDay();
                break;
        }
        
        $end = Carbon::now()->endOfDay();

        // 1. Financial KPIs
        $revenueVal = Invoice::where('status', 'paid')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount') + 
            RetailSale::whereBetween('created_at', [$start, $end])
            ->sum('total_amount');

        $procurementVal = PurchaseOrder::where('status', 'received')
            ->whereBetween('created_at', [$start, $end])
            ->sum('total_amount');

        // Calculate COGS for profit analysis (Cost of items sold)
        $retailCogs = DB::table('retail_sale_items')
            ->join('retail_sales', 'retail_sale_items.retail_sale_id', '=', 'retail_sales.id')
            ->join('drugs', 'retail_sale_items.drug_id', '=', 'drugs.id')
            ->whereBetween('retail_sales.created_at', [$start, $end])
            ->sum(DB::raw('retail_sale_items.quantity * CAST(drugs.trade_price AS DECIMAL(10,2))'));

        $outstandingVal = Invoice::where('status', 'pending')->sum('amount');
        $profitVal = max(0, $revenueVal - $retailCogs);

        // 2. Inventory Health
        $lowStock = InventoryItem::with('drug')
            ->where('quantity', '<', 10)
            ->limit(5)
            ->get();

        $expiringSoon = InventoryItem::with('drug')
            ->whereBetween('expiry_date', [Carbon::now(), Carbon::now()->addDays(30)])
            ->limit(5)
            ->get();

        // 3. Revenue Trends
        $trends = [];
        $intervals = 7;
        for ($i = $intervals - 1; $i >= 0; $i--) {
            if ($range === '7days' || $range === '30days') {
                $date = Carbon::now()->subDays($i);
                $dStart = $date->copy()->startOfDay();
                $dEnd = $date->copy()->endOfDay();
                $label = $date->format('D');
            } else {
                $date = Carbon::now()->subMonths($i);
                $dStart = $date->copy()->startOfMonth();
                $dEnd = $date->copy()->endOfMonth();
                $label = $date->format('M');
            }

            $rev = Invoice::where('status', 'paid')
                ->whereBetween('created_at', [$dStart, $dEnd])
                ->sum('amount') + 
                RetailSale::whereBetween('created_at', [$dStart, $dEnd])
                ->sum('total_amount');

            $cogs = DB::table('retail_sale_items')
                ->join('retail_sales', 'retail_sale_items.retail_sale_id', '=', 'retail_sales.id')
                ->join('drugs', 'retail_sale_items.drug_id', '=', 'drugs.id')
                ->whereBetween('retail_sales.created_at', [$dStart, $dEnd])
                ->sum(DB::raw('retail_sale_items.quantity * CAST(drugs.trade_price AS DECIMAL(10,2))'));

            // Fulfillment Data (Wholesale)
            $newWholesale = \App\Models\WholesaleOrder::whereBetween('created_at', [$dStart, $dEnd])->count();
            $fulfilledWholesale = \App\Models\WholesaleOrder::where('status', 'completed')
                ->whereBetween('updated_at', [$dStart, $dEnd])
                ->count();

            $trends[] = [
                'label' => $label,
                'revenue' => (float)$rev,
                'profit' => (float)max(0, $rev - $cogs),
                'new_wholesale' => $newWholesale,
                'fulfilled_wholesale' => $fulfilledWholesale,
            ];
        }

        // 4. Top Selling Meds
        $topSelling = \App\Models\RetailSaleItem::with('drug')
            ->select('drug_id', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(subtotal) as total_revenue'))
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('drug_id')
            ->orderBy('total_quantity', 'desc')
            ->limit(10)
            ->get();

        // 5. Supplier Performance
        $supplierPerformance = PurchaseOrder::with('supplier')
            ->select('supplier_id', DB::raw('COUNT(*) as total_orders'), DB::raw('SUM(total_amount) as total_spent'))
            ->where('status', 'received')
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('supplier_id')
            ->orderBy('total_spent', 'desc')
            ->limit(10)
            ->get();

        $totalNew = array_sum(array_column($trends, 'new_wholesale'));
        $totalFulfilled = array_sum(array_column($trends, 'fulfilled_wholesale'));
        $fulfillmentRate = $totalNew > 0 ? round(($totalFulfilled / $totalNew) * 100) : 0;

        return [
            'stats' => [
                'revenue' => number_format($revenueVal, 2),
                'expenses' => number_format($procurementVal, 2),
                'profit' => number_format($profitVal, 2),
                'outstanding' => number_format($outstandingVal, 2),
                'fulfillmentRate' => $fulfillmentRate,
            ],
            'inventory' => [
                'lowStock' => $lowStock,
                'expiringSoon' => $expiringSoon,
            ],
            'topSelling' => $topSelling,
            'supplierPerformance' => $supplierPerformance,
            'trends' => $trends,
        ];
    }

    public function export(Request $request)
    {
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=pharmacy_report_" . date('Y-m-d') . ".csv",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Metric', 'Value']);
            
            // Basic Summary
            fputcsv($file, ['Total Revenue', Invoice::where('status', 'paid')->sum('amount') + RetailSale::sum('total_amount')]);
            fputcsv($file, ['Total Expenses', PurchaseOrder::where('status', 'received')->sum('total_amount')]);
            fputcsv($file, ['Outstanding', Invoice::where('status', 'pending')->sum('amount')]);
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
