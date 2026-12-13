<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserDisplayTheme;
use Illuminate\Database\Eloquent\Model;

final class UserPreference extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'display_theme' => UserDisplayTheme::class,
            'email_notifications' => 'boolean',
            'push_notifications' => 'boolean',
        ];
    }
}
