<?php

declare(strict_types=1);

namespace App\Services\Users\Dtos;

final readonly class CreateUserData
{
    public string $emailAddress;

    public function __construct(
        public string $name,
        string $emailAddress,
        #[\SensitiveParameter]
        public string $plainTextPassword,
    ) {
        $this->emailAddress = mb_strtolower(trim($emailAddress));
    }
}
