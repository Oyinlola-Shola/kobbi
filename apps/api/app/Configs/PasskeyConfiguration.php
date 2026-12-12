<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class PasskeyConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function settings(): array
    {
        $rpId = $this->configuration->get('passkeys.rp_id');
        $name = $this->configuration->get('passkeys.rp_name');
        $origins = $this->configuration->get('passkeys.origins');
        abort_unless(is_string($rpId) && filter_var($rpId, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && is_string($name) && $name !== '' && is_array($origins) && count($origins) > 0, 503);
        foreach ($origins as $origin) {
            abort_unless(is_string($origin) && $this->validOrigin($origin, $rpId), 503);
        }

        return [$rpId, $name, $origins];
    }

    private function validOrigin(string $origin, string $rpId): bool
    {
        if (preg_match('/^android:apk-key-hash:[A-Za-z0-9_-]{43}$/', $origin) === 1) {
            return true;
        }
        $url = parse_url($origin);
        if (! is_array($url) || ! isset($url['scheme'], $url['host'])
            || isset($url['user']) || isset($url['pass']) || isset($url['path']) || isset($url['query']) || isset($url['fragment'])) {
            return false;
        }
        $host = strtolower($url['host']);
        $rpId = strtolower($rpId);
        $matchesRp = $host === $rpId || str_ends_with($host, '.'.$rpId);
        $secure = $url['scheme'] === 'https' || ($url['scheme'] === 'http' && $host === 'localhost' && $rpId === 'localhost');

        return $matchesRp && $secure;
    }
}
