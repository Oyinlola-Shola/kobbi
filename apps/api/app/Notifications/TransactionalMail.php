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
        #[\SensitiveParameter] public readonly string $messageText,
        #[\SensitiveParameter] public readonly ?string $actionUrl = null,
    ) {}

    public function build(): self
    {
        return $this->subject($this->mailSubject)->view('mail.transactional')->text('mail.transactional-text');
    }
}
