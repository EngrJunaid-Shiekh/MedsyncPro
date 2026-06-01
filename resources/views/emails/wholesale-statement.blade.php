<!DOCTYPE html>
<html>
<body>
    <h3>Dear {{ $customer->name }},</h3>
    
    @if($customer->current_balance > 0)
        <p>This is an automated reminder regarding your outstanding balance with <strong>MedSync PRO</strong>.</p>
        <p>Your current pending balance is: <strong>{{ $currency }} {{ number_format($customer->current_balance, 2) }}</strong>.</p>
        <p>Please find the detailed account statement attached to this email. We kindly request you to settle the outstanding amount within your agreed credit terms ({{ $customer->credit_terms }}).</p>
        <p>If you have already made the payment, please ignore this email or send us the reference details for reconciliation.</p>
    @else
        <p>We are writing to provide you with your latest account statement from <strong>MedSync PRO</strong>.</p>
        <p>Your account is currently in good standing. 
            @if($customer->current_balance < 0)
                You have a credit balance of <strong>{{ $currency }} {{ number_format(abs($customer->current_balance), 2) }}</strong> which will be applied to your future orders.
            @else
                Your current balance is <strong>{{ $currency }} 0.00</strong>.
            @endif
        </p>
        <p>Thank you for being a valued partner. Please find your detailed statement attached for your records.</p>
    @endif

    <br>
    <p>Best Regards,</p>
    <p><strong>Accounts Department</strong><br>MedSync PRO Pharmacy</p>
</body>
</html>
