<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\TransactionalMailInterface;
use App\Notifications\TransactionalMail;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

final readonly class LaravelTransactionalMail implements TransactionalMailInterface
{
    public function __construct(private Repository $configuration) {}

    public function send(string $recipient, string $subject, #[\SensitiveParameter] string $message, #[\SensitiveParameter] ?string $actionUrl = null): void
    {
        $mailer = $this->configuration->get('mail.default');
        $transport = $this->configuration->get("mail.mailers.{$mailer}.transport");
        if (! in_array($transport, ['smtp', 'ses', 'postmark', 'resend', 'sendmail', 'array'], true)
            || ($transport === 'array' && $this->configuration->get('app.env') !== 'testing')) {
            throw new RuntimeException('A non-logging mail transport is required.');
        }

        Mail::mailer($mailer)->to($recipient)->send(new TransactionalMail($subject, $message, $actionUrl));
    }
}
