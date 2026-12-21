<?php

declare(strict_types=1);

namespace App\Services\Escrow\Commands;

use App\Errors\EscrowNotEligibleException;
use App\Interfaces\EscrowReleaseRepositoryInterface;

final readonly class ReleaseEligibleEscrowsCommand
{
    public function __construct(
        private EscrowReleaseRepositoryInterface $escrows,
        private ReleaseEscrowFundsAfterBuyerConfirmsReceiptCommand $release,
    ) {}

    public function releaseEligibleEscrows(): int
    {
        $afterId = null;
        $released = 0;
        do {
            $candidates = $this->escrows->getEscrowReleaseCandidates($afterId);
            foreach ($candidates as $candidate) {
                $afterId = $candidate->id;
                try {
                    $this->release->releaseEscrowFundsAfterBuyerConfirmsReceipt($candidate->store_id, $candidate->order_id);
                    $released++;
                } catch (EscrowNotEligibleException) {
                }
            }
        } while ($candidates !== []);

        return $released;
    }
}
