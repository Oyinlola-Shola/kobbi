<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'collection_id', 'product_id', 'sort_order'])]
final class CollectionProduct extends Model
{
    use HasUuids;

    public $timestamps = false;
}
