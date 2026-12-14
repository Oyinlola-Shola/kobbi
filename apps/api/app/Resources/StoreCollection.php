<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

final class StoreCollection extends ResourceCollection
{
    public $collects = StoreResource::class;
}
