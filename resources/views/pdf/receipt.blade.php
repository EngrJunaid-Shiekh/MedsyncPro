<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt #{{ $sale->invoice_number }}</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #333; line-height: 1.5; font-size: 12px; }
        .header { text-align: center; border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 20px; }
        .logo { color: #4f46e5; font-size: 24px; font-weight: bold; }
        .store-info { margin-bottom: 20px; text-align: center; }
        .receipt-details { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background-color: #f3f4f6; text-align: left; padding: 10px; border-bottom: 1px solid #e5e7eb; }
        td { padding: 10px; border-bottom: 1px solid #e5e7eb; }
        .totals { float: right; width: 250px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; color: #9ca3af; font-size: 10px; border-top: 1px solid #f3f4f6; padding-top: 10px; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .indigo { color: #4f46e5; }
    </style>
</head>
<body>
    <div class="header">
        @if($settings['logo'])
            <div style="margin-bottom: 5px;">
                <img src="{{ public_path('storage/' . $settings['logo']) }}" style="max-height: 50px; max-width: 150px;">
            </div>
        @endif
        
        <div class="logo">
            {!! str_replace('PRO', '<span style="background: #4f46e5; color: #fff; padding: 2px 5px; border-radius: 4px; font-size: 0.6em; vertical-align: baseline; position: relative; top: -2px; margin-left: 2px;">PRO</span>', $settings['name']) !!}
        </div>

        <div class="store-info" style="margin-top: 5px;">
            {{ $settings['address'] }}<br>
            Phone: {{ $settings['phone'] }}
        </div>
    </div>

    <div class="receipt-details">
        <table style="border: none;">
            <tr style="border: none;">
                <td style="border: none; padding: 0;"><strong>Invoice:</strong> {{ $sale->invoice_number }}</td>
                <td style="border: none; padding: 0; text-align: right;"><strong>Date:</strong> {{ $sale->created_at->format('M d, Y h:i A') }}</td>
            </tr>
            <tr style="border: none;">
                <td style="border: none; padding: 0;"><strong>Patient:</strong> {{ $sale->patient ? $sale->patient->name : 'Walk-in' }}</td>
                <td style="border: none; padding: 0; text-align: right;"><strong>Payment:</strong> {{ ucfirst($sale->payment_method) }}</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Price</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
            <tr>
                <td>
                    <div class="font-bold">{{ $item->drug->name }}</div>
                    <div style="font-size: 10px; color: #6b7280;">{{ $item->drug->strength }}</div>
                </td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $settings['currency'] }} {{ number_format($item->unit_price, 2) }}</td>
                <td class="text-right">{{ $settings['currency'] }} {{ number_format($item->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <table style="border: none;">
            <tr style="border: none;">
                <td style="border: none;">Subtotal:</td>
                <td style="border: none; text-align: right;">{{ $settings['currency'] }} {{ number_format($sale->subtotal, 2) }}</td>
            </tr>
            @if($sale->discount > 0)
            <tr style="border: none;">
                <td style="border: none;">Discount:</td>
                <td style="border: none; text-align: right;">- {{ $settings['currency'] }} {{ number_format($sale->discount, 2) }}</td>
            </tr>
            @endif
            @if($sale->tax > 0)
            <tr style="border: none;">
                <td style="border: none;">Tax:</td>
                <td style="border: none; text-align: right;">{{ $settings['currency'] }} {{ number_format($sale->tax, 2) }}</td>
            </tr>
            @endif
            <tr style="border: none; font-size: 16px; font-weight: bold; color: #4f46e5;">
                <td style="border: none;">Total:</td>
                <td style="border: none; text-align: right;">{{ $settings['currency'] }} {{ number_format($sale->total_amount, 2) }}</td>
            </tr>
        </table>
    </div>

    <div style="clear: both;"></div>

    <div class="footer">
        <p style="margin: 0;">{{ $settings['footer'] }}</p>
        <p style="margin: 0; font-size: 8px;">This is a computer-generated receipt and does not require a physical signature.</p>
    </div>
</body>
</html>
