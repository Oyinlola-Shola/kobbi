<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StoreColorTheme;
use App\Enums\StorePublicationStatus;
use App\Enums\StoreThemeTemplate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['owner_user_id', 'name', 'slug', 'publication_status', 'theme_template', 'color_theme', 'description', 'support_email', 'timezone'])]
final class Store extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'publication_status' => StorePublicationStatus::class,
            'theme_template' => StoreThemeTemplate::class,
            'color_theme' => StoreColorTheme::class,
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(StoreMember::class);
    }
}
