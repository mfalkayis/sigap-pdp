<?php

namespace App\Mail;

use App\Enums\NotificationType;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DeadlineReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $incidentUrl;

    public function __construct(
        public User $dpo,
        public Incident $incident,
        public NotificationType $type
    ) {
        $this->incidentUrl = route('incidents.show', $incident->id);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[SiGAP-PDP] {$this->type->label()} — {$this->incident->code}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.deadline-reminder',
        );
    }
}
