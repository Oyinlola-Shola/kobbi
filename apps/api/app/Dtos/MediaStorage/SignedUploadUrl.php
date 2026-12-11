<?php

declare(strict_types=1);

namespace App\Dtos\MediaStorage;

use DateTimeImmutable;

final readonly class SignedUploadUrl
{
    public function __construct(
        public string $uploadUrl,
        public array $requiredRequestHeaders,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}
