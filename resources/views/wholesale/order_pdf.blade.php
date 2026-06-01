<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Wholesale Order #{{ $order->id }}</title>
    <style>
        @page { size: A4; margin: 0; }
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
            margin: 15px 0 30px 0; 
        }
        
        .meta-table { width: 100%; margin-bottom: 30px; table-layout: fixed; border-collapse: collapse; }
        .meta-table td { vertical-align: top; border: none; padding: 0; }
        
        .label { 
            font-size: 10px; 
            color: #6b7280; 
            text-transform: uppercase; 
            margin-bottom: 5px; 
        }
        .customer-name { 
            font-size: 18px; 
            font-weight: bold; 
            color: #111827; 
            margin: 0; 
        }
        .customer-details { 
            font-size: 11px; 
            color: #4b5563; 
            margin-top: 4px; 
            line-height: 1.4;
        }
        
        .meta-title { font-size: 10px; color: #6b7280; text-transform: uppercase; display: block; margin-bottom: 2px; }
        .meta-value { font-size: 14px; font-weight: bold; color: #111827; }
        .meta-indigo { color: #4f46e5; }
        
        .section-tag { 
            font-size: 12px; 
            font-weight: bold; 
            color: #111827; 
            border-bottom: 1px solid #333; 
            display: block; 
            padding-bottom: 5px; 
            margin-bottom: 15px; 
        }
        
        .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .items-table th { 
            background-color: #f9fafb; 
            padding: 10px; 
            text-align: left; 
            border-bottom: 1px solid #e5e7eb; 
            font-size: 10px; 
            text-transform: uppercase; 
            color: #6b7280; 
        }
        .items-table td { 
            padding: 10px; 
            border-bottom: 1px solid #f3f4f6; 
            font-size: 11px; 
        }
        
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        
        .summary-card { 
            background: #fef2f2; 
            border: 1px solid #fee2e2; 
            padding: 15px; 
            border-radius: 8px; 
            margin-top: 20px; 
            width: 300px;
            float: right;
        }
        .summary-title { color: #b91c1c; font-weight: bold; font-size: 14px; margin-bottom: 5px; text-transform: uppercase; }
        .summary-amount { font-size: 24px; font-weight: bold; color: #b91c1c; }
        
        .footer { 
            position: absolute; 
            bottom: 40px; 
            left: 40px; 
            right: 40px; 
            text-align: center; 
            color: #9ca3af; 
            font-size: 10px; 
            border-top: 1px solid #f3f4f6; 
            padding-top: 10px;
        }
        .footer p { margin: 0; margin-bottom: 5px; }
        
        .clear { clear: both; }
    </style>
</head>
<body>
    <div class="header">
        @if($settings['logo'])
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

    <table class="meta-table">
        <tr>
            <td width="60%">
                <div class="label">BILL TO:</div>
                <div class="customer-name">{{ $order->wholesaleCustomer->name }}</div>
                <div class="customer-details">
                    {{ $order->wholesaleCustomer->address }}<br>
                    Phone: {{ $order->wholesaleCustomer->phone }}<br>
                    Email: {{ strtolower($order->wholesaleCustomer->email) }}
                </div>
            </td>
            <td width="40%" class="text-right">
                <div style="margin-bottom: 15px;">
                    <span class="meta-title">INVOICE DATE:</span>
                    <span class="meta-value">{{ \Carbon\Carbon::parse($order->order_date)->format('M d, Y') }}</span>
                </div>
                <div>
                    <span class="meta-title">CREDIT TERMS:</span>
                    <span class="meta-value meta-indigo">Net 30</span>
                </div>
                <div style="margin-top: 10px;">
                    <span class="meta-title">ORDER ID:</span>
                    <span class="meta-value" style="color: #6b7280; font-size: 11px;">#WS-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="section-tag">ACCOUNT SUMMARY</div>

    <table class="items-table">
        <thead>
            <tr>
                <th>REF #</th>
                <th>DESCRIPTION</th>
                <th>QTY</th>
                <th>UNIT PRICE</th>
                <th>TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td style="color: #6b7280;">#ITM-{{ $item->id }}</td>
                    <td class="font-bold">{{ $item->drug->name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $settings['currency'] }} {{ number_format($item->unit_price, 2) }}</td>
                    <td class="font-bold">{{ $settings['currency'] }} {{ number_format($item->total_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-container" style="margin-top: 30px;">
        <table class="totals-table" style="width: 280px; float: right; border-collapse: collapse;">
            <tr>
                <td style="font-size: 10px; color: #9ca3af; text-transform: uppercase; font-weight: bold; padding: 4px 0;">Subtotal</td>
                <td style="text-align: right; font-size: 11px; font-weight: bold; padding: 4px 0;">{{ $settings['currency'] }} {{ number_format($order->total_amount, 2) }}</td>
            </tr>
            <tr style="border-bottom: 1px solid #f3f4f6;">
                <td style="font-size: 10px; color: #9ca3af; text-transform: uppercase; font-weight: bold; padding: 4px 0; padding-bottom: 10px;">Tax (0%)</td>
                <td style="text-align: right; font-size: 11px; font-weight: bold; padding: 4px 0; padding-bottom: 10px;">{{ $settings['currency'] }} 0.00</td>
            </tr>
            <tr>
                <td colspan="2" style="color: #4f46e5; font-size: 10px; font-weight: bold; text-transform: uppercase; padding-top: 15px;">Total Amount</td>
            </tr>
            <tr>
                <td colspan="2" style="font-size: 22px; font-weight: bold; color: #4f46e5; letter-spacing: -1px; line-height: 1; text-align: right;">{{ $settings['currency'] }} {{ number_format($order->total_amount, 2) }}</td>
            </tr>
            <tr>
                <td style="font-size: 10px; color: #9ca3af; text-transform: uppercase; font-weight: bold; padding-top: 15px;">Payment Status</td>
                <td style="text-align: right; padding-top: 15px;">
                    <span style="font-size: 10px; font-weight: bold; text-transform: uppercase; color: {{ $order->payment_status === 'paid' ? '#059669' : ($order->payment_status === 'partial' ? '#bc8412' : '#b91c1c') }}">
                        @if($order->payment_status === 'paid')
                            COMPLETE
                        @elseif($order->payment_status === 'partial')
                            PENDING
                        @else
                            UNPAID
                        @endif
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <div class="clear"></div>

    <div class="footer">
        <p>{{ $settings['footer'] ?? 'Thank you for choosing MedSync PRO!' }}</p>
        Generated by {{ $settings['name'] }} on {{ date('Y-m-d H:i:s') }}<br>
        This is a computer-generated document and does not require a signature.
    </div>
</body>
</html>
