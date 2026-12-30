<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StorePublicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['owner_user_id', 'name', 'slug', 'publication_status', 'cover_media_file_id', 'description', 'support_email', 'timezone'])]
final class Store extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'publication_status' => StorePublicationStatus::class,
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

    public function coverMediaFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'cover_media_file_id');
    }
}
