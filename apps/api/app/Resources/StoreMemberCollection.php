<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

final class StoreMemberCollection extends ResourceCollection
{
    public $collects = StoreMemberResource::class;
}
