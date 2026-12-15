<?php

declare(strict_types=1);

namespace App\Enums;

enum MediaFileStatus: string
{
    case Pending = 'pending';
    case Verifying = 'verifying';
    case Uploaded = 'uploaded';
    case Failed = 'failed';
    case Expired = 'expired';
    case Deleting = 'deleting';
    case Removed = 'removed';
}
