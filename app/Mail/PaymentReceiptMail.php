<?php

namespace App\Mail;

use App\Models\PaymentTransaction;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $billingUrl;

    public function __construct(
        public User $dpo,
        public PaymentTransaction $transaction,
        public Subscription $subscription
    ) {
        $this->billingUrl = route('billing.index');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[SiGAP-PDP] Payment Receipt — {$this->transaction->order_id}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-receipt',
        );
    }
}
