```mermaid
stateDiagram-v2
    direction TB

    [*] --> AwaitingPayment: createOrderForSingleStore
    AwaitingPayment --> Cancelled: payment window expired (stock reservation released)
    AwaitingPayment --> Paid: verified and reconciled payment (funds locked in escrow)

    Paid --> AcceptedBySeller: acceptStoreOrder (permission orders.manage)
    Paid --> RejectedBySeller: rejectStoreOrder (full refund from locked funds)
    RejectedBySeller --> Refunded

    AcceptedBySeller --> Preparing: startOrderPreparation
    Preparing --> Dispatched: dispatchOrderDelivery (delivery record created)

    state Dispatched {
        direction LR
        [*] --> InTransit
        InTransit --> InTransit: recordDeliveryTrackingEvent
        InTransit --> OutForDelivery
        OutForDelivery --> DeliveryAttemptFailed
        DeliveryAttemptFailed --> OutForDelivery: retry
    }

    Dispatched --> Delivered: recordOrderDelivered (optional delivery evidence in R2)

    Delivered --> ReceiptConfirmed: confirmOrderReceipt by buyer
    Delivered --> ReceiptAutoConfirmed: receipt fallback policy (configured days elapsed, no dispute)
    Delivered --> Disputed: openOrderDispute by buyer

    Dispatched --> Disputed: openOrderDispute (not delivered)
    Disputed --> UnderAdministrativeReview: administrator assigned
    UnderAdministrativeReview --> ReceiptConfirmed: resolved for seller
    UnderAdministrativeReview --> Refunded: resolved for buyer (full or partial refund)

    ReceiptConfirmed --> EscrowReleaseEligible
    ReceiptAutoConfirmed --> EscrowReleaseEligible
    EscrowReleaseEligible --> Completed: releaseEscrowFundsAfterBuyerConfirmsReceipt (funds move to withdrawable)

    Completed --> [*]
    Refunded --> [*]
    Cancelled --> [*]

    note right of Delivered
        A seller marking an order as delivered
        never makes funds withdrawable on its own.
    end note
```
