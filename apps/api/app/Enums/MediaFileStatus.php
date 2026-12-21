<?php

declare(strict_types=1);

namespace App\Enums;

enum MediaFileStatus: string
{
    case Pending = 'pending';
    case Uploaded = 'uploaded';
    case Failed = 'failed';
}
