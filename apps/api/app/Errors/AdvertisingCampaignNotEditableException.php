<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class AdvertisingCampaignNotEditableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Only draft campaigns can be edited.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::AdvertisingCampaignNotEditable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}
