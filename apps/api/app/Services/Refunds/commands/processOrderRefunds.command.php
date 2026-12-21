<?php

declare(strict_types=1);

namespace App\Services\Refunds\Commands;

use App\Configs\RefundConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Dtos\FundsTransfers\StoreFundsTransferData;
use App\Dtos\Payments\PaymentRefundData;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\OrderRefundRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Types\Money;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class ProcessOrderRefundsCommand
{
    public function __construct(
        private OrderRefundRepositoryInterface $refunds,
        private FundsTransferProviderInterface $transfers,
        private PaymentProviderInterface $payments,
        private RefundConfiguration $configuration,
    ) {}

    public function processOrderRefunds(): int
    {
        if (! $this->configuration->isExecutionEnabled()) {
            return 0;
        }
        $afterId = null;
        $processed = 0;
        do {
            $candidates = $this->refunds->getPendingOrderRefunds($afterId);
            foreach ($candidates as $candidate) {
                $afterId = $candidate->id;
                try {
                    $this->refunds->withOrderRefundLock($candidate->id, function (object $refund, bool $blocked) use (&$processed): void {
                        if ($this->processRefund($refund, $blocked)) {
                            $processed++;
                        }
                    });
                } catch (Throwable $exception) {
                    Log::warning('Order refund deferred.', ['refundId' => $candidate->id, 'exceptionType' => $exception::class]);
                }
            }
        } while ($candidates !== []);

        return $processed;
    }

    private function processRefund(object $refund, bool $blocked): bool
    {
        if ($refund->commission_returned_at === null) {
            if ($blocked) {
                return false;
            }
            $transfer = new StoreFundsTransferData('refund-commission-'.$refund->id, $refund->provider_account_reference,
                Money::fromMinorUnits((int) $refund->commission_minor, $refund->currency), $refund->provider_charge_reference,
                'Commission return for refund');
            $result = $refund->provider_transfer_reference === null
                ? $this->transfers->sendFundsFromPlatformToStore($transfer)
                : $this->transfers->getPlatformToStoreTransfer($transfer, $refund->provider_transfer_reference);
            $this->refunds->recordRefundTransfer($refund->id, $result);

            return true;
        }
        $data = new PaymentRefundData('refund-'.$refund->id, $refund->provider_account_reference,
            $refund->provider_charge_reference, Money::fromMinorUnits((int) $refund->gross_minor, $refund->currency), $refund->reason);
        $result = $refund->provider_refund_reference === null
            ? $this->payments->findPaymentRefund($data)
            : $this->payments->getPaymentRefund($data, $refund->provider_refund_reference);
        if ($result === null) {
            if ($blocked) {
                return false;
            }
            $result = $this->payments->refundPayment($data);
        }
        $this->refunds->recordOrderRefund($refund->id, $result);

        return true;
    }
}
