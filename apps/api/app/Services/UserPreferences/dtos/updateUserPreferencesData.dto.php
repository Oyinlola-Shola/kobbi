<?php

declare(strict_types=1);

namespace App\Services\UserPreferences\Dtos;

final readonly class UpdateUserPreferencesData
{
    public function __construct(public array $fields)
    {
    }
}
