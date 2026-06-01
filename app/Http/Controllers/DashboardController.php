<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\InventoryItem;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        // Pharmacy-First Stats
        $stats = [
            'total_sales_today' => Invoice::whereDate('created_at', Carbon::today())->where('status', 'paid')->sum('amount'),
            'wholesale_revenue' => \App\Models\WholesaleOrder::where('payment_status', 'paid')->sum('total_amount'),
            'low_stock_count' => InventoryItem::where('quantity', '<', 10)->count(),
            'pending_prescriptions' => Prescription::where('status', 'pending')->count(),
            'total_receivables' => Invoice::where('status', '!=', 'paid')->sum('amount') + \App\Models\WholesaleOrder::where('payment_status', '!=', 'paid')->sum('total_amount'),
            'total_payables' => \App\Models\PurchaseOrder::where('payment_status', '!=', 'paid')->sum('total_amount'),
        ];

        // Sales vs Dues (Last 12 Months)
        $salesVsDues = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = Carbon::today()->subMonths($i);
            $month = $date->format('M');
            
            // Retail Sales (Paid + Unpaid Invoices)
            $retailSales = Invoice::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->sum('amount');
            
            // Wholesale Sales (Paid + Unpaid Orders)
            $wholesaleSales = \App\Models\WholesaleOrder::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->sum('total_amount');

            // Total Revenue (Paid + Unpaid)
            $sales = $retailSales + $wholesaleSales;
            
            // Pending Receivables (What customers owe you)
            $dues = Invoice::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->where('status', '!=', 'paid')
                ->sum('amount')
                + \App\Models\WholesaleOrder::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->where('payment_status', '!=', 'paid')
                ->sum('total_amount');

            // Purchase Dues (What you owe suppliers - Payables)
            $payables = \App\Models\PurchaseOrder::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->where('payment_status', '!=', 'paid')
                ->sum('total_amount');
            
            $salesVsDues[] = [
                'month' => $month,
                'sales' => (float)$sales,
                'retail' => (float)$retailSales,
                'wholesale' => (float)$wholesaleSales,
                'dues' => (float)$dues,
                'payables' => (float)$payables,
            ];
        }

        // Inventory by Category
        $inventoryByCategory = \App\Models\Drug::select('category', DB::raw('count(*) as count'))
            ->groupBy('category')
            ->orderBy('count', 'desc')
            ->take(6)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'low_stock_items' => InventoryItem::with('drug')->where('quantity', '<', 20)->latest()->take(5)->get(),
            'salesVsDues' => $salesVsDues,
            'inventoryByCategory' => $inventoryByCategory,
        ]);
    }
}
