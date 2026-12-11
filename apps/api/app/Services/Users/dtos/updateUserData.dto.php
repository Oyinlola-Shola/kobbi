<?php

declare(strict_types=1);

namespace App\Services\Users\Dtos;

final readonly class UpdateUserData
{
    public ?string $emailAddress;

    public function __construct(
        public ?string $name = null,
        ?string $emailAddress = null,
    ) {
        $this->emailAddress = $emailAddress === null ? null : mb_strtolower(trim($emailAddress));
    }
}
