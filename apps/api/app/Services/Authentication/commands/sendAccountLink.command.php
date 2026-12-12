<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Exceptions\AccountMailUnavailableException;
use App\Interfaces\AccountCredentialRepositoryInterface;
use App\Interfaces\TransactionalMailInterface;
use App\Models\User;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final readonly class SendAccountLinkCommand
{
    public function __construct(
        private AccountCredentialRepositoryInterface $credentials,
        private TransactionalMailInterface $mail,
        private Repository $configuration,
    ) {}

    public function sendAccountLink(?User $user, string $purpose): void
    {
        if ($user === null) {
            return;
        }
        try {
            $verification = $purpose === 'verify_email';
            $url = $this->configuration->get($verification ? 'account_mail.verification_url' : 'account_mail.password_reset_url');
            $minutes = (int) $this->configuration->get($verification ? 'account_mail.verification_expiry_minutes' : 'account_mail.password_reset_expiry_minutes');
            if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
                || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_FRAGMENT) !== null || $minutes < 1) {
                throw new RuntimeException;
            }
            $token = bin2hex(random_bytes(32));
            if (! $this->credentials->issue($user, $purpose, $token, $minutes)) {
                return;
            }
            $link = $url.'#'.http_build_query(['email' => $user->email, 'token' => $token], '', '&', PHP_QUERY_RFC3986);
            $this->mail->send($user->email, $verification ? 'Verify your email' : 'Reset your password',
                $verification ? 'Verify your Kobbi email address using this link.' : 'Reset your Kobbi password using this link.', $link);
        } catch (Throwable) {
            Log::warning('Account email delivery failed.');
            throw new AccountMailUnavailableException;
        }
    }
}
