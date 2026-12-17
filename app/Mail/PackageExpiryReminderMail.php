<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PackageExpiryReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: config('app.name').' — Membership Expiry Reminder (3 Days Remaining)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.package-expiry-reminder',
        );
    }
}
