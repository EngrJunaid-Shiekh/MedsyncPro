<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Medication Catalog - {{ date('M d, Y') }}</title>
    <style>
        @page { size: A4 landscape; margin: 0; }
        body { 
            font-family: 'Helvetica', 'Arial', sans-serif; 
            color: #111827; 
            margin: 0; 
            padding: 40px; 
            line-height: 1.4;
            background-color: #ffffff;
        }

        .header { text-align: center; margin-bottom: 25px; }
        .logo-img { max-height: 50px; margin-bottom: 8px; }
        
        .pharmacy-name { 
            font-size: 26px; 
            font-weight: bold; 
            color: #4f46e5; 
            display: inline;
        }
        .pro-badge { 
            background: #4f46e5; 
            color: #ffffff; 
            padding: 2px 5px; 
            border-radius: 4px; 
            font-size: 14px; 
            font-weight: bold;
            margin-left: 2px;
            vertical-align: baseline;
            position: relative;
            top: -2px;
        }
        
        .system-type { 
            font-size: 10px; 
            color: #666; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            margin: 5px 0; 
        }
        .contact-info { 
            font-size: 10px; 
            color: #666; 
        }
        
        .divider { 
            border-bottom: 2px solid #4f46e5; 
            width: 100%; 
            margin: 15px 0 20px 0; 
        }

        .catalog-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: #4b5563;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px; 
            table-layout: fixed;
        }
        th { 
            background-color: #f9fafb; 
            padding: 10px 5px; 
            text-align: left; 
            border-bottom: 1px solid #e5e7eb; 
            font-size: 9px; 
            text-transform: uppercase; 
            color: #6b7280; 
        }
        td { 
            padding: 10px 5px; 
            border-bottom: 1px solid #f3f4f6; 
            font-size: 10px; 
            vertical-align: top;
            word-wrap: break-word;
        }
        
        .medication-name { font-weight: bold; color: #111827; font-size: 11px; }
        .brand-name { color: #6b7280; font-size: 9px; }
        .sku-code { font-family: monospace; color: #4b5563; }
        .price { font-weight: bold; text-align: right; }
        .stock { font-weight: bold; }
        .stock-in { color: #059669; }
        .stock-low { color: #dc2626; }

        .footer { 
            position: fixed; 
            bottom: 20px; 
            left: 40px; 
            right: 40px; 
            text-align: center; 
            color: #9ca3af; 
            font-size: 9px; 
            border-top: 1px solid #f3f4f6; 
            padding-top: 10px;
        }
        .pagenum:before {
            content: counter(page);
        }
    </style>
</head>
<body>
    <div class="header">
        @if(isset($settings['logo']) && $settings['logo'])
            <img src="{{ public_path('storage/' . $settings['logo']) }}" class="logo-img">
        @endif
        <div class="pharmacy-name-container">
            <span class="pharmacy-name">{{ str_replace('PRO', '', $settings['name']) }}</span><span class="pro-badge">PRO</span>
        </div>
        <div class="system-type">B2B Wholesale Management System</div>
        <div class="contact-info">
            {{ $settings['address'] }} | Phone: {{ $settings['phone'] }}
        </div>
    </div>

    <div class="divider"></div>

    <div class="catalog-title">Complete Medication Catalog | Exported on {{ date('M d, Y') }}</div>

    <table>
        <thead>
            <tr>
                <th width="4%">S.No</th>
                <th width="14%">Medication</th>
                <th width="9%">Category</th>
                <th width="10%">Stock</th>
                <th width="12%">Strength & Form</th>
                <th width="9%">SKU</th>
                <th width="9%" style="text-align: right;">Retail</th>
                <th width="9%" style="text-align: right;">Wholesale</th>
                <th width="9%" style="text-align: right;">Trade</th>
                <th width="15%">Supplier</th>
            </tr>
        </thead>
        <tbody>
            @foreach($drugs as $drug)
            <tr>
                <td style="text-align: center; color: #6b7280;">{{ $loop->iteration }}</td>
                <td>
                    <div class="medication-name">{{ $drug->name }}</div>
                    <div class="brand-name">{{ $drug->brand }}</div>
                </td>
                <td>{{ $drug->category ?: 'General' }}</td>
                <td>
                    <div class="stock {{ $drug->total_stock > ($drug->reorder_level ?? 0) ? 'stock-in' : 'stock-low' }}">
                        {{ $drug->total_stock }} Units
                    </div>
                    <div style="font-size: 8px; color: #9ca3af;">
                        ({{ floor($drug->total_stock / ($drug->conversion_factor ?: 1)) }} {{ $drug->unit_type ?: 'Boxes' }})
                    </div>
                </td>
                <td>
                    <div>{{ $drug->strength }}</div>
                    <div style="font-size: 8px; text-transform: uppercase; color: #9ca3af;">{{ $drug->form }}</div>
                </td>
                <td class="sku-code">{{ $drug->sku }}</td>
                <td class="price">{{ $settings['currency'] }} {{ number_format($drug->price, 2) }}</td>
                <td class="price" style="color: #4f46e5;">{{ $settings['currency'] }} {{ number_format($drug->wholesale_price, 2) }}</td>
                <td class="price" style="color: #059669;">{{ $settings['currency'] }} {{ number_format($drug->trade_price, 2) }}</td>
                <td>{{ $drug->supplier->name ?? 'No Supplier' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        MedSync PRO - Precision Medicine Management | Page <span class="pagenum"></span>
        <br>
        {{ $settings['footer'] }}
    </div>
</body>
</html>
