<?php

declare(strict_types=1);

namespace App\Enums;

use App\Constants\MediaUploadConstants;

enum MediaPurpose: string
{
    case StoreCover = 'store_cover';
    case StoreLogo = 'store_logo';
    case StoreVerification = 'store_verification';
    case ProductImage = 'product_image';
    case MessageAttachment = 'message_attachment';
    case SupportEvidence = 'support_evidence';

    public function isPublicImage(): bool
    {
        return in_array($this, [self::StoreCover, self::StoreLogo, self::ProductImage], true);
    }

    public function requiresStoreOwner(): bool
    {
        return in_array($this, [self::StoreCover, self::StoreLogo, self::StoreVerification, self::ProductImage], true);
    }

    public function maximumUploadBytes(): int
    {
        return $this === self::StoreVerification
            ? MediaUploadConstants::MAXIMUM_VERIFICATION_BYTES
            : MediaUploadConstants::MAXIMUM_IMAGE_AND_ATTACHMENT_BYTES;
    }
}
