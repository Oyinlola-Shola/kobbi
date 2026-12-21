<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreThemeTemplate: string
{
    case Classic = 'classic';
    case Editorial = 'editorial';
    case Bold = 'bold';
    case Minimal = 'minimal';
    case Playful = 'playful';
}
