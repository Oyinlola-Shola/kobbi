<?php

declare(strict_types=1);

namespace App\Services\Wallets\Commands;

use App\Dtos\Payments\LedgerLine;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Errors\LedgerPostingException;
use App\Interfaces\LedgerRepositoryInterface;

final readonly class PostLedgerTransactionCommand
{
    public function __construct(private LedgerRepositoryInterface $ledger)
    {
    }

    public function postLedgerTransaction(string $storeId, string $reference, string $key, LedgerTransactionType $type, array $lines): string
    {
        $debits = 0;
        $credits = 0;
        $currency = null;
        if (count($lines) < 2 || $reference === '' || $key === '') {
            throw new LedgerPostingException;
        }
        foreach ($lines as $line) {
            if (! $line instanceof LedgerLine || $line->amount->amountInMinorUnits <= 0
                || ($currency !== null && $currency !== $line->amount->currencyCode)) {
                throw new LedgerPostingException;
            }
            $currency = $line->amount->currencyCode;
            $amount = $line->amount->amountInMinorUnits;
            if ($line->direction === LedgerEntryDirection::Debit) {
                if ($amount > PHP_INT_MAX - $debits) {
                    throw new LedgerPostingException;
                }
                $debits += $amount;
            } else {
                if ($amount > PHP_INT_MAX - $credits) {
                    throw new LedgerPostingException;
                }
                $credits += $amount;
            }
        }
        if ($debits !== $credits) {
            throw new LedgerPostingException;
        }

        return $this->ledger->postLedgerTransaction($storeId, $reference, $key, $type, $lines);
    }
}
