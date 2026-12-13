<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

final class UserAddressCollection extends ResourceCollection
{
    public $collects = UserAddressResource::class;

    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return [
            'links' => $default['links'],
            'meta' => ['pagination' => [
                'perPage' => $paginated['per_page'],
                'nextCursor' => $paginated['next_cursor'],
                'previousCursor' => $paginated['prev_cursor'],
            ]],
        ];
    }
}
