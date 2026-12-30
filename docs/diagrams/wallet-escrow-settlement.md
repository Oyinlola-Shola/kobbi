```mermaid
flowchart TD
    Payment["Verified platform charge"] --> Locked["Store locked ledger balance"]
    Payment --> Fee["Record platform processing expense"]
    Locked --> Dispute["Dispute hold"]
    Dispute --> Refund["Verified full refund"]
    Dispute --> Locked
    Locked --> Receipt["Buyer confirms receipt after delivery"]
    Receipt --> Gate{"No holds or disputes and fee settled?"}
    Gate -->|No| Locked
    Gate -->|Yes| Transfer["BACHs platform to seller transfer"]
    Transfer --> Verify{"Transfer verified paid?"}
    Verify -->|No| Retry["Reconcile transfer"]
    Retry --> Verify
    Verify -->|Yes| Available["Store withdrawable balance"]
    Available --> Request["Authorized seller withdrawal request"]
    Request --> Reserve["Reserve withdrawable funds"]
    Reserve --> Payout["BACHs seller payout"]
    Payout --> Result{"Verified payout result"}
    Result -->|Paid| Complete["Complete reservation"]
    Result -->|Failed| Available
```
