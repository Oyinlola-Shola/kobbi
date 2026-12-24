<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'product_id', 'user_id', 'question', 'answer', 'answered_by', 'answered_at'])]
final class ProductQuestion extends Model
{
    use HasUuids;
}
