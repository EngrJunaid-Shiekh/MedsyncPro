<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Outstanding Statement - {{ $customer->name }}</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #333; font-size: 12px; }
        .header { text-align: right; border-bottom: 2px solid #4f46e5; padding-bottom: 20px; }
        .title { font-size: 24px; font-weight: bold; color: #4f46e5; }
        .subtitle { font-size: 10px; color: #666; text-transform: uppercase; letter-spacing: 1px; }
        .section { margin-top: 30px; }
        .grid { width: 100%; }
        .col { width: 50%; vertical-align: top; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background-color: #f9fafb; padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 10px; text-transform: uppercase; color: #6b7280; }
        td { padding: 10px; border-bottom: 1px solid #f3f4f6; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; color: #9ca3af; font-size: 10px; border-top: 1px solid #f3f4f6; padding-top: 10px; }
        .summary-card { background: #fef2f2; border: 1px solid #fee2e2; padding: 15px; border-radius: 8px; margin-top: 20px; }
        .summary-title { color: #b91c1c; font-weight: bold; font-size: 14px; margin-bottom: 5px; }
    </style>
</head>
<body>
    <div class="header" style="text-align: center;">
        @if($settings['logo'])
            <div style="margin-bottom: 5px;">
                <img src="{{ public_path('storage/' . $settings['logo']) }}" style="max-height: 50px; max-width: 150px;">
            </div>
        @endif
        <div class="title">
            {!! str_replace('PRO', '<span style="background: #4f46e5; color: #fff; padding: 2px 5px; border-radius: 4px; font-size: 0.6em; vertical-align: baseline; position: relative; top: -2px; margin-left: 2px;">PRO</span>', $settings['name']) !!}
        </div>
        <div class="subtitle">B2B Wholesale Management System</div>
        <div style="font-size: 10px; color: #666; margin-top: 5px;">
            {{ $settings['address'] }} | Phone: {{ $settings['phone'] }}
        </div>
    </div>

    <table class="grid section" style="margin-top: 40px;">
        <tr>
            <td class="col" style="border:none;">
                <h4 style="margin:0 0 5px 0; color: #6b7280; font-size: 10px; text-transform: uppercase;">BILL TO:</h4>
                <div class="font-bold" style="font-size: 18px; color: #111827;">{{ $customer->name }}</div>
                <div style="color: #4b5563; margin-top: 4px;">{{ $customer->address }}</div>
                <div style="color: #4b5563;">Phone: {{ $customer->phone }}</div>
                <div style="color: #4b5563;">Email: {{ $customer->email }}</div>
            </td>
            <td class="col text-right" style="border:none; vertical-align: bottom;">
                <div style="margin-bottom: 15px;">
                    <span style="color: #6b7280; font-size: 10px; text-transform: uppercase; display: block; margin-bottom: 2px;">STATEMENT DATE:</span>
                    <span class="font-bold" style="font-size: 14px;">{{ now()->format('M d, Y') }}</span>
                </div>
                <div>
                    <span style="color: #6b7280; font-size: 10px; text-transform: uppercase; display: block; margin-bottom: 2px;">CREDIT TERMS:</span>
                    <span class="font-bold" style="color: #4f46e5;">{{ $customer->credit_terms }}</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="section">
        <div class="font-bold" style="border-bottom: 1px solid #333; padding-bottom: 5px;">ACCOUNT SUMMARY</div>
        <table>
            <thead>
                <tr>
                    <th>Ref #</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th class="text-right">Debit (+)</th>
                    <th class="text-right">Credit (-)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ledger as $item)
                <tr>
                    <td>{{ $item['ref'] }}</td>
                    <td>{{ $item['date']->format('M d, Y') }}</td>
                    <td>
                        {{ $item['type'] }}
                        @if(isset($item['order_id']) && $item['order_id'])
                            <div style="font-size: 8px; color: #6366f1;">for #WS-{{ $item['order_id'] }}</div>
                        @elseif($item['type'] === 'Payment' && isset($item['ref']) && str_contains($item['ref'], 'PAY'))
                            {{-- Check if we can find the order ID from logic --}}
                        @endif
                    </td>
                    <td class="text-right">{{ $item['debit'] ? number_format($item['debit'], 2) : '-' }}</td>
                    <td class="text-right">{{ $item['credit'] ? number_format($item['credit'], 2) : '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="summary-card" style="background: {{ $customer->current_balance > 0 ? '#fef2f2' : '#f0fdf4' }}; border: 1px solid {{ $customer->current_balance > 0 ? '#fee2e2' : '#dcfce7' }};">
        <div class="summary-title" style="color: {{ $customer->current_balance > 0 ? '#b91c1c' : '#15803d' }};">
            {{ $customer->current_balance > 0 ? 'TOTAL OUTSTANDING BALANCE' : 'TOTAL ACCOUNT CREDIT' }}
        </div>
        <div style="font-size: 24px; font-weight: bold; color: {{ $customer->current_balance > 0 ? '#b91c1c' : '#15803d' }};">
            {{ $currency }} {{ number_format(abs($customer->current_balance), 2) }}
        </div>
        <p style="margin-top: 5px; font-size: 10px; color: {{ $customer->current_balance > 0 ? '#991b1b' : '#166534' }};">
            @if($customer->current_balance > 0)
                * Please clear the outstanding balance within your agreed settlement window ({{ $customer->credit_terms }}) to avoid account suspension.
            @else
                * You have a credit balance which will be applied to your future orders.
            @endif
        </p>
    </div>

    <div class="footer">
        <p style="margin: 0; margin-bottom: 5px;">{{ $settings['footer'] }}</p>
        Generated by {{ $settings['name'] }} on {{ now()->format('Y-m-d H:i:s') }}<br>
        This is a computer-generated document and does not require a signature.
    </div>
</body>
</html>
