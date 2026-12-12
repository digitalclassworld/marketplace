<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountThankYouMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $accountKind = 'customer',
        public ?string $sellerCode = null,
        public ?string $businessName = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $title = $this->accountKind === 'seller'
            ? 'Thank You for Registering as a Seller on Digital Class Marketplace!'
            : 'Thank You for Creating Your Account on Digital Class Marketplace!';

        return new Envelope(subject: $title);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-thank-you',
        );
    }
}
