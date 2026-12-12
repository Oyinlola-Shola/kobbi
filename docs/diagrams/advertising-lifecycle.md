```mermaid
stateDiagram-v2
    direction LR

    [*] --> Draft: createAdvertisingCampaign (store member with advertising.manage)
    Draft --> Configured: set objective, promoted store or product, placements, schedule, budget
    Configured --> Draft: edit configuration

    Configured --> BudgetValidation: submitAdvertisingCampaignForReview
    state BudgetValidation <<choice>>
    BudgetValidation --> Configured: invalid budget or promoted product not owned by store
    BudgetValidation --> AwaitingPayment: budget valid

    AwaitingPayment --> PaymentFailed: payment not verified
    PaymentFailed --> AwaitingPayment: retry payment
    AwaitingPayment --> PendingModeration: campaign payment verified and posted to ledger

    PendingModeration --> Rejected: administrator rejects (refund posted to ledger)
    PendingModeration --> Approved: administrator approves
    Rejected --> [*]

    Approved --> Active: start date reached (scheduler)

    state Active {
        direction LR
        [*] --> Serving
        Serving --> ImpressionRecorded: recordAdvertisingImpression (deduplicated)
        ImpressionRecorded --> Serving
        Serving --> ClickRecorded: recordAdvertisingClick (deduplicated)
        ClickRecorded --> ConversionRecorded: order paid within attribution window
        ClickRecorded --> Serving
        ConversionRecorded --> Serving
        Serving --> BillingRecorded: billing job charges spend against prepaid budget
        BillingRecorded --> Serving
    }

    Active --> Paused: store member pauses or moderation hold
    Paused --> Active: resume while budget and schedule remain valid
    Active --> Exhausted: budget fully spent
    Active --> Expired: end date reached
    Paused --> Expired: end date reached

    Exhausted --> Reporting
    Expired --> Reporting
    Reporting: Final report (impressions, clicks, conversions, spend). Unused budget released via ledger.
    Reporting --> [*]
```
