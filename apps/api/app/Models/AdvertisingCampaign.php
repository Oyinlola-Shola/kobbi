<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdvertisingCampaignStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'product_id', 'name', 'budget_minor', 'funded_minor', 'spent_minor', 'currency', 'status', 'review_reason', 'reviewed_by'])]
final class AdvertisingCampaign extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['status' => AdvertisingCampaignStatus::class, 'budget_minor' => 'integer', 'funded_minor' => 'integer', 'spent_minor' => 'integer'];
    }
}
