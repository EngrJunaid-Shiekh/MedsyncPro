<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Pharmacy Analytics Report</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #4f46e5; padding-bottom: 10px; }
        .header h1 { color: #4f46e5; margin: 0; text-transform: uppercase; letter-spacing: 2px; }
        .header p { margin: 5px 0; color: #666; font-weight: bold; }
        .section { margin-bottom: 25px; }
        .section-title { font-size: 14px; font-weight: bold; color: #111827; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px; margin-bottom: 10px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #f9fafb; color: #6b7280; font-weight: bold; text-align: left; padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 10px; text-transform: uppercase; }
        td { padding: 10px; border-bottom: 1px solid #f3f4f6; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .kpi-container { overflow: hidden; margin-bottom: 20px; }
        .kpi-card { width: 23%; float: left; border: 1px solid #e5e7eb; padding: 15px; border-radius: 8px; margin-right: 2%; }
        .kpi-card:last-child { margin-right: 0; }
        .kpi-label { font-size: 8px; color: #6b7280; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; }
        .kpi-value { font-size: 18px; font-weight: bold; color: #4f46e5; margin-top: 5px; }
        .kpi-value.expenses { color: #e11d48; }
        .kpi-value.profit { color: #059669; }
        .kpi-value.outstanding { color: #d97706; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 10px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 5px; }
        .clear { clear: both; }
    </style>
</head>
<body>
    <div class="header">
        <h1>MedSync PRO</h1>
        <p>Analytics & Performance Report</p>
        <div style="font-size: 10px; color: #9ca3af; margin-top: 10px;">Range: {{ strtoupper($range) }} | Generated at: {{ $date }}</div>
    </div>

    <div class="section">
        <div class="section-title">Financial Overview</div>
        <table style="border: none; margin-bottom: 20px;">
            <tr>
                <td style="width: 25%; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px;">
                    <div class="kpi-label">Revenue</div>
                    <div class="kpi-value">{{ $stats['revenue'] }}</div>
                </td>
                <td style="width: 25%; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px;">
                    <div class="kpi-label">Expenses</div>
                    <div class="kpi-value expenses">{{ $stats['expenses'] }}</div>
                </td>
                <td style="width: 25%; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px;">
                    <div class="kpi-label">Net Profit</div>
                    <div class="kpi-value profit">{{ $stats['profit'] }}</div>
                </td>
                <td style="width: 25%; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px;">
                    <div class="kpi-label">Outstanding</div>
                    <div class="kpi-value outstanding">{{ $stats['outstanding'] }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Top Selling Medicines</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 10%;">Rank</th>
                    <th style="width: 50%;">Medicine</th>
                    <th class="text-center" style="width: 20%;">Qty Sold</th>
                    <th class="text-right" style="width: 20%;">Total Revenue</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topSelling as $index => $item)
                <tr>
                    <td>#{{ $index + 1 }}</td>
                    <td style="font-weight: bold;">{{ $item->drug->name }}</td>
                    <td class="text-center">{{ $item->total_quantity }}</td>
                    <td class="text-right">${{ number_format($item->total_revenue, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center" style="padding: 20px; color: #9ca3af;">No sales data available for this range.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section" style="page-break-before: always;">
        <div class="section-title">Supplier Performance</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 60%;">Supplier Name</th>
                    <th class="text-center" style="width: 20%;">Total Orders</th>
                    <th class="text-right" style="width: 20%;">Total Spent</th>
                </tr>
            </thead>
            <tbody>
                @forelse($supplierPerformance as $item)
                <tr>
                    <td style="font-weight: bold;">{{ $item->supplier->name }}</td>
                    <td class="text-center">{{ $item->total_orders }}</td>
                    <td class="text-right">${{ number_format($item->total_spent, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="text-center" style="padding: 20px; color: #9ca3af;">No supplier performance data available for this range.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Inventory Alerts (Low Stock)</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 50%;">Medicine</th>
                    <th class="text-center" style="width: 25%;">Current Stock</th>
                    <th class="text-center" style="width: 25%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inventory['lowStock'] as $item)
                <tr>
                    <td>{{ $item->drug->name }}</td>
                    <td class="text-center">{{ $item->quantity }} units</td>
                    <td class="text-center" style="color: #e11d48; font-weight: bold;">REORDER REQ</td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="text-center" style="padding: 20px; color: #9ca3af;">All inventory levels are healthy.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="footer">
        &copy; {{ date('Y') }} MedSync PRO - Advanced Pharmacy Management Solution. All rights reserved.
    </div>
</body>
</html>
