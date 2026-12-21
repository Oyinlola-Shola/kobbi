<?php

declare(strict_types=1);

namespace App\Services\StoreMembers\Commands;

use App\Configs\StoreMemberInvitationConfiguration;
use App\Constants\StoreMemberInvitationLimits;
use App\Errors\AccountMailUnavailableException;
use App\Interfaces\StoreMemberInvitationRepositoryInterface;
use App\Interfaces\TransactionalMailInterface;
use App\Models\StoreMemberInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class CreateStoreMemberInvitationCommand
{
    public function __construct(
        private StoreMemberInvitationRepositoryInterface $invitations,
        private StoreMemberInvitationConfiguration $configuration,
        private TransactionalMailInterface $mail,
    ) {
    }

    public function createStoreMemberInvitation(
        string $storeId,
        User $inviter,
        string $email,
        string $role,
    ): StoreMemberInvitation {
        $url = $this->configuration->getInvitationUrl();
        if ($url === null) {
            throw new AccountMailUnavailableException();
        }
        $token = bin2hex(random_bytes(StoreMemberInvitationLimits::TOKEN_BYTES));
        $invitation = $this->invitations->createStoreMemberInvitation(
            $storeId, $inviter, mb_strtolower(trim($email)), $role,
            hash('sha256', $token), now()->addHours(StoreMemberInvitationLimits::EXPIRY_HOURS),
        );

        try {
            $actionUrl = rtrim($url, '/').'#'.http_build_query([
                'storeId' => $storeId,
                'email' => $invitation->email,
                'token' => $token,
            ], '', '&', PHP_QUERY_RFC3986);
            $this->mail->send($invitation->email, 'You are invited to a Kobbi store',
                'Accept this invitation to join the store. It expires in '.StoreMemberInvitationLimits::EXPIRY_HOURS.' hours.', $actionUrl);
        } catch (Throwable) {
            $this->invitations->deleteStoreMemberInvitation($invitation->id);
            Log::warning('Store member invitation delivery failed.');
            throw new AccountMailUnavailableException();
        }

        return $invitation;
    }
}
