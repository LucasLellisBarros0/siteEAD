<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * "Fale conosco" message from /contact. Port of the legacy
 * ContactController::buildEmailBody(): subject "Atendimento: {assunto}",
 * Reply-To = the visitor, table with name/e-mail/matrícula/assunto + message.
 */
class ContactFormSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $fromEmail,
        public readonly string $registration,
        public readonly string $topic,
        public readonly string $messageBody,
    ) {
    }

    public function fullName(): string
    {
        return trim("{$this->firstName} {$this->lastName}");
    }

    public function build(): self
    {
        return $this->subject("Atendimento: {$this->topic}")
            ->replyTo($this->fromEmail, $this->fullName())
            ->view('emails.contact-form', ['fullName' => $this->fullName()]);
    }
}
