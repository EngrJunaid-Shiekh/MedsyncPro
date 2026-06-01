<?php

namespace App\Mail;

use App\Models\WholesaleCustomer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class WholesaleStatementMail extends Mailable
{
    use Queueable, SerializesModels;

    public $customer;
    public $pdfContent;
    public $currency;

    public function __construct(WholesaleCustomer $customer, $pdfContent, $currency = 'PKR')
    {
        $this->customer = $customer;
        $this->pdfContent = $pdfContent;
        $this->currency = $currency;
    }

    public function envelope(): Envelope
    {
        $status = $this->customer->current_balance > 0 ? 'Outstanding Payment Statement' : 'Account Activity Statement';
        
        return new Envelope(
            subject: $status . ' - ' . $this->customer->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.wholesale-statement',
        );
    }

    public function attachments(): array
    {
        \Log::info("Building attachments for " . $this->customer->name . ". Content Length: " . strlen($this->pdfContent));
        
        return [
            Attachment::fromData(fn () => $this->pdfContent, 'Statement_' . date('Y-m-d') . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
