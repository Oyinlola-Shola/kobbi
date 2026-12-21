<?php

declare(strict_types=1);

namespace App\Services\Escrow\Commands;

use App\Dtos\FundsTransfers\StoreFundsTransferData;
use App\Constants\BachsProtocolConstants;
use App\Enums\ProcessingFeePayer;
use App\Interfaces\EscrowRepositoryInterface;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\PaymentProviderInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class RecoverEscrowProcessingFeesCommand
{
    public function __construct(
        private EscrowRepositoryInterface $escrows,
        private PaymentProviderInterface $payments,
        private FundsTransferProviderInterface $transfers,
    ) {}

    public function recoverEscrowProcessingFees(): int
    {
        $count = 0;
        $afterId = null;
        do {
            $candidates = $this->escrows->getPendingFeeRecoveries($afterId);
            foreach ($candidates as $candidate) {
                $afterId = $candidate->id;
                try {
                    $count += (int) $this->recoverFee($candidate);
                } catch (Throwable $exception) {
                    Log::warning('Escrow fee recovery deferred.', ['escrowId' => $candidate->id, 'exceptionType' => $exception::class]);
                }
            }
        } while ($candidates !== []);

        return $count;
    }

    private function recoverFee(object $candidate): bool
    {
        $account = $candidate->provider_account_reference;
        $charge = $candidate->verified_charge_reference;
        $verified = $this->payments->verifyPaymentTransaction($account, $charge);
        if ($verified->providerPaymentReference !== $charge) {
            return false;
        }
        $this->escrows->holdOrderProceedsInEscrow($candidate->store_id, $candidate->payment_id, $verified);
        $fee = $verified->providerProcessingFee;
        if ($verified->processingFeePaidBy !== ProcessingFeePayer::KobbiPlatform || $fee === null) {
            return false;
        }
        $claim = $this->escrows->claimEscrowFeeRecovery($candidate->store_id, $candidate->id, $fee);
        if ($claim === null) {
            return false;
        }
        $reference = $claim['reference'];
        $data = new StoreFundsTransferData('escrow-fee-'.$candidate->id, $account, $fee, $charge, 'Processing fee recovery');
        $transfer = $reference === null
            ? $this->transfers->recoverFundsFromStoreToPlatform($data)
            : $this->transfers->getStoreToPlatformTransfer($data, $reference);
        $paid = $transfer->providerTransferStatus === BachsProtocolConstants::PAID_TRANSFER_STATUS;
        $this->escrows->recordEscrowFeeRecovery($candidate->store_id, $candidate->id, $fee, $transfer->providerTransferReference, $paid);

        return $paid;
    }
}
