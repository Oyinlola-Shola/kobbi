<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\CatalogueSearchLimits;
use App\Constants\DiscoveryFeedLimits;
use Illuminate\Foundation\Http\FormRequest;

final class DiscoverySearchActivityRequest extends FormRequest
{
    public function rules(): array
    {
        return ['query' => ['required', 'string', 'min:'.DiscoveryFeedLimits::MINIMUM_SEARCH_LENGTH, 'max:'.CatalogueSearchLimits::MAXIMUM_QUERY_LENGTH]];
    }
}
