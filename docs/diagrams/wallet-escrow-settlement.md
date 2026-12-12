```mermaid
flowchart TB
    subgraph PaymentIn["1. Verified payment"]
        VerifiedPayment["Verified and reconciled BACHs payment<br/>(see payment-flow.md)"]
        LedgerPosting["postVerifiedBuyerPaymentToLedger()<br/>balanced debit and credit entries<br/>integer minor units · unique reference"]
    end

    subgraph StoreWallet["2. Store wallet (balances derived from ledger accounts)"]
        LockedBalance[["LOCKED BALANCE<br/>store escrow ledger account<br/>cannot be withdrawn"]]
        WithdrawableBalance[["WITHDRAWABLE BALANCE<br/>store available ledger account"]]
    end

    subgraph Fulfilment["3. Fulfilment (see order-fulfilment.md)"]
        OrderFulfilled["Seller fulfils and dispatches order"]
        DeliveryConfirmed["Delivery recorded"]
        BuyerConfirmsReceipt["Buyer confirms receipt<br/>OrderReceipts service"]
        ReceiptFallback["Documented fallback policy<br/>auto-confirm after configured days<br/>with no open dispute<br/>(config: kobbi.escrow)"]
    end

    subgraph Release["4. Escrow release"]
        ReleaseEligibility{"isEscrowReleaseEligible()<br/>receipt confirmed or fallback met<br/>no open dispute · no fraud hold<br/>hold period elapsed"}
        CommissionDeduction["Processing fee recorded after settlement<br/>(store-borne, recovered by transfer if Kobbi advanced it)"]
        EscrowRelease["releaseEscrowFundsAfterBuyerConfirmsReceipt()<br/>Debit store locked · Credit store withdrawable<br/>(money already in store BACHs balance, payouts manual)"]
    end

    subgraph Withdrawal["5. Withdrawal"]
        WithdrawalRequest["requestStoreWithdrawal()<br/>permission: finance.withdraw<br/>Idempotency-Key required"]
        WithdrawalValidation{"amount ≤ withdrawable balance?<br/>payout account verified?<br/>within limits? (row lock on wallet)"}
        WithdrawalHold["Debit withdrawable · Credit withdrawal pending"]
        WithdrawalProcessing["BACHs POST /v1/payouts as store account<br/>(queue job, Idempotency-Key)"]
        WithdrawalReconciliation{"payout.paid or payout.failed?"}
        WithdrawalCompleted["Debit withdrawal pending · Credit provider clearing<br/>status: completed"]
        WithdrawalReversal["Reversal: Debit withdrawal pending · Credit withdrawable<br/>status: reversed"]
        WithdrawalRejected["Rejected — no ledger change"]
    end

    subgraph Exceptions["Refund and dispute branches"]
        DisputeOpened["Dispute opened by buyer"]
        DisputeHold["Dispute hold<br/>funds stay locked; release blocked"]
        DisputeResolvedSeller["Resolved for seller → release continues"]
        RefundIssued["Refund or partial refund<br/>Debit store locked · Credit buyer refund payable"]
    end

    subgraph Reconciliation["6. Reconciliation (scheduler)"]
        DailyReconciliation["reconcileLedgerWithProviderTransactions()<br/>flags mismatches for administrators"]
    end

    VerifiedPayment --> LedgerPosting --> LockedBalance
    LockedBalance --> OrderFulfilled --> DeliveryConfirmed
    DeliveryConfirmed --> BuyerConfirmsReceipt
    DeliveryConfirmed --> ReceiptFallback
    BuyerConfirmsReceipt --> ReleaseEligibility
    ReceiptFallback --> ReleaseEligibility
    ReleaseEligibility -- "not eligible" --> LockedBalance
    ReleaseEligibility -- "eligible" --> CommissionDeduction --> EscrowRelease --> WithdrawableBalance

    LockedBalance -. "withdrawal attempt on locked funds: ALWAYS REJECTED" .-x WithdrawalRequest
    WithdrawableBalance --> WithdrawalRequest --> WithdrawalValidation
    WithdrawalValidation -- "no" --> WithdrawalRejected
    WithdrawalValidation -- "yes" --> WithdrawalHold --> WithdrawalProcessing --> WithdrawalReconciliation
    WithdrawalReconciliation -- "confirmed" --> WithdrawalCompleted
    WithdrawalReconciliation -- "failed" --> WithdrawalReversal --> WithdrawableBalance

    LockedBalance --> DisputeOpened --> DisputeHold
    DisputeHold --> DisputeResolvedSeller --> ReleaseEligibility
    DisputeHold --> RefundIssued

    LedgerPosting -.-> DailyReconciliation
    WithdrawalCompleted -.-> DailyReconciliation
    RefundIssued -.-> DailyReconciliation
```
