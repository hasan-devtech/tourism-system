<?php

namespace App\Mail;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationInvite extends Mailable
{
    use Queueable, SerializesModels;

    public $oneTimeUrl;
    public $email;
    /**
     * Create a new message instance.
     */
    public function __construct($oneTimeUrl,$email)
    {
        $this->oneTimeUrl=$oneTimeUrl;
        $this->email=$email;
    }
    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('T.trip@gmail.com', 'T.trip Company'),
            subject: 'Registration Invite',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'registration-invite',
            with: [
                "oneTimeUrl"=>$this->oneTimeUrl
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
