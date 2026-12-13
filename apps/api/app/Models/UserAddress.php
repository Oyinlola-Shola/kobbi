<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class UserAddress extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'recipient_name', 'phone_number', 'address_line_1', 'address_line_2',
        'city', 'region', 'postal_code', 'country_code',
    ];
}
