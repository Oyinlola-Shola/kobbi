<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StoreAccountProvisioningStatus;
use Illuminate\Database\Eloquent\Model;

final class StoreConnectedAccount extends Model
{
    protected $primaryKey = 'store_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['provisioning_status' => StoreAccountProvisioningStatus::class];
    }
}
