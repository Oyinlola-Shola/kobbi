<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

final class TransactionalMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly string $mailSubject,
        public readonly string $messageText,
        public readonly string $actionUrl,
    ) {}

    public function build(): self
    {
        return $this->subject($this->mailSubject)->text('mail.transactional');
    }
}
