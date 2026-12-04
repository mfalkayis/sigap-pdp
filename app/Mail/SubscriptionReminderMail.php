<?php

namespace App\Mail;

use App\Enums\NotificationType;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $billingUrl;

    public function __construct(
        public User $dpo,
        public NotificationType $type,
        public Subscription $subscription
    ) {
        $this->billingUrl = route('billing.index');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[SiGAP-PDP] {$this->type->label()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscription-reminder',
        );
    }
}
