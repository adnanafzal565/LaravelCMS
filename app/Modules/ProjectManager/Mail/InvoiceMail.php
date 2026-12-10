<?php

namespace App\Modules\ProjectManager\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

use App\Modules\ProjectManager\Models\Invoice;

// PREMIUM: the email that delivers an invoice to the client
class InvoiceMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public Invoice $invoice,
        public string $url
    ) {
    }

    public function build()
    {
        return $this->subject("Invoice " . $this->invoice->number . " from " . site_title())
            ->view("ProjectManager::emails/invoice")
            ->text("ProjectManager::emails/invoice-text");
    }
}