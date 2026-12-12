<?php

declare(strict_types=1);

namespace App\Services\Authentication\Queries;

use App\Interfaces\PasskeyRepositoryInterface;
use App\Models\User;

final readonly class ListPasskeysQuery
{
    public function __construct(private PasskeyRepositoryInterface $passkeys) {}

    public function listPasskeys(User $user): array
    {
        return $this->passkeys->list($user);
    }
}
