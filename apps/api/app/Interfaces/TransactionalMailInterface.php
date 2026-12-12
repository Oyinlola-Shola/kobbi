<?php

declare(strict_types=1);

namespace App\Interfaces;

interface TransactionalMailInterface
{
    public function send(string $recipient, string $subject, #[\SensitiveParameter] string $message, #[\SensitiveParameter] ?string $actionUrl = null): void;
}
