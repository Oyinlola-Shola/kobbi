```mermaid
sequenceDiagram
    actor Buyer
    actor Seller
    participant API as Kobbi API
    participant Bachs as BACHs
    participant Ledger as PostgreSQL ledger
    Buyer->>API: Create payment for one store order
    API->>Bachs: Platform checkout without account header
    Bachs-->>Buyer: Hosted checkout
    Buyer->>Bachs: Pay
    Bachs->>API: Signed payment event
    API->>Bachs: Verify platform payment
    API->>Ledger: Record verified payment as locked
    API->>Bachs: Read settled processing fee
    API->>Ledger: Record platform fee expense
    Seller->>API: Record delivery
    Buyer->>API: Confirm receipt
    API->>API: Check holds and release eligibility
    API->>Bachs: Transfer seller share
    API->>Bachs: Verify transfer
    API->>Ledger: Move locked to withdrawable
    Seller->>API: Request withdrawal
    API->>Ledger: Reserve withdrawable funds
    API->>Bachs: Create seller payout
    API->>Bachs: Verify payout
    API->>Ledger: Complete or reverse reservation
```
