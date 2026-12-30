<?php

declare(strict_types=1);

namespace App\Utils;

use App\Errors\PaymentProviderResponseInvalidException;

final class SecureRedirectUrl
{
    public static function validate(string $url): string
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
            throw new PaymentProviderResponseInvalidException('bachs', 'invalid redirect URL');
        }

        return $url;
    }
}
