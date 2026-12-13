<?php

declare(strict_types=1);

namespace App\Resources;

use App\Constants\UserAccountFields;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserAddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $address = $this->resource;
        assert($address instanceof UserAddress);

        $fields = [];

        foreach (UserAccountFields::ADDRESS_COLUMNS as $field => $column) {
            $fields[$field] = $address->getAttribute($column);
        }

        return [
            'id' => $address->id,
            ...$fields,
            'createdAt' => $address->created_at?->toIso8601String(),
        ];
    }
}
