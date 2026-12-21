<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class StoreMemberInvitationConfiguration
{
    public function __construct(private Repository $configuration)
    {
    }

    public function getInvitationUrl(): ?string
    {
        $url = $this->configuration->get('account_mail.store_member_invitation_url');
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
            || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_FRAGMENT) !== null) {
            return null;
        }

        return $url;
    }
}
