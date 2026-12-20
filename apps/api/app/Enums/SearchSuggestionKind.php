<?php

declare(strict_types=1);

namespace App\Enums;

enum SearchSuggestionKind: string
{
    case Category = 'category';
    case Store = 'store';
    case Product = 'product';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
