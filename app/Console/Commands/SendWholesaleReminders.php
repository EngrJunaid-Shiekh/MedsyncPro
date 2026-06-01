<?php

namespace App\Console\Commands;

use App\Models\WholesaleCustomer;
use App\Models\WholesaleOrder;
use App\Models\Setting;
use App\Mail\WholesaleStatementMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class SendWholesaleReminders extends Command
{
    protected $signature = 'wholesale:send-reminders {--customer= : Target a specific customer ID}';
    protected $description = 'Send automated payment reminders to wholesale customers with outstanding balances';

    public function handle()
    {
        $customerId = $this->option('customer');
        $query = WholesaleCustomer::query();

        if ($customerId) {
            $query->where('id', $customerId);
        } else {
            $query->where('current_balance', '>', 0);
        }

        $customers = $query->get();
        $sentCount = 0;

        foreach ($customers as $customer) {
            // Check if any order is overdue
            $days = $this->parseCreditTerms($customer->credit_terms);
            $hasOverdue = WholesaleOrder::where('wholesale_customer_id', $customer->id)
                ->where('payment_status', 'unpaid')
                ->where('order_date', '<=', now()->subDays($days))
                ->exists();

            if ($hasOverdue || $this->option('customer')) {
                $this->sendStatement($customer);
                $sentCount++;
                $this->info("Reminder sent to: {$customer->name}");
            }
        }

        Log::info("Wholesale reminders processed. Total sent: {$sentCount}");
        $this->info("Total reminders processed: {$sentCount}");
    }

    private function sendStatement(WholesaleCustomer $customer)
    {
        if (!$customer->email) return;

        $ledger = $customer->getLedgerData();
        $currency = Setting::get('currency_symbol', 'PKR');
        
        $settings = [
            'name' => Setting::get('pharmacy_name', 'MedSync PRO'),
            'address' => Setting::get('pharmacy_address', '123 Health Care Avenue, Medical District'),
            'phone' => Setting::get('pharmacy_phone', '+92 300 1234567'),
            'footer' => Setting::get('invoice_footer', 'Thank you for choosing MedSync PRO.'),
            'logo' => Setting::get('pharmacy_logo'),
            'currency' => $currency,
        ];

        $pdf = Pdf::loadView('pdf.wholesale-statement', [
            'customer' => $customer,
            'ledger' => $ledger,
            'currency' => $currency,
            'settings' => $settings
        ]);

        $pdfOutput = $pdf->output();
        Log::info("PDF Generated. Length: " . strlen($pdfOutput) . " bytes");

        try {
            Log::info("Attempting to send email statement to: {$customer->email}");
            Mail::to($customer->email)->send(new WholesaleStatementMail($customer, $pdfOutput, $currency));
            Log::info("Email statement sent successfully to: {$customer->email}");
        } catch (\Exception $e) {
            Log::error("Failed to send email statement to {$customer->email}: " . $e->getMessage());
        }
    }



    private function parseCreditTerms($terms)
    {
        if (preg_match('/Net (\d+)/i', $terms, $matches)) {
            return (int)$matches[1];
        }
        return 0; // Default to 0 for COD or unknown
    }
}
