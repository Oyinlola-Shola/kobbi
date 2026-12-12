```mermaid
---
title: Kobbi financial ERD — payments, virtual accounts, ledger, escrow, and withdrawals
---
erDiagram
    stores {
        uuid id PK
    }
    orders {
        uuid id PK
        uuid store_id FK
    }
    payment_transactions {
        uuid id PK
        uuid order_id FK
        uuid store_id FK
        string provider "bachs"
        string provider_reference UK "ch_ direct charge on store account"
        string kobbi_reference UK
        bigint platform_fee_minor "Kobbi commission"
        bigint processing_fee_minor "store-borne, known after settlement"
        string processing_fee_paid_by "merchant | platform"
        bigint amount_minor
        char currency
        string status "initialized | verified | failed | refunded"
    }
    payment_webhook_events {
        uuid id PK
        string provider
        string provider_event_id UK "duplicate protection"
        jsonb payload
        boolean signature_verified
        timestamp processed_at
    }
    virtual_accounts {
        uuid id PK
        uuid store_id FK
        string provider_account_reference UK
        string account_number "masked in API responses"
        string bank_name
        string account_name
        string status
    }
    virtual_account_assignments {
        uuid id PK
        uuid virtual_account_id FK
        uuid store_id FK
        timestamp assigned_at
        timestamp unassigned_at
    }
    wallets {
        uuid id PK
        uuid store_id FK, UK
        string bachs_connected_account_id UK "acct_ store Connect account"
        char currency
    }
    ledger_accounts {
        uuid id PK
        uuid wallet_id FK "null for platform accounts"
        string account_type "store_locked | store_withdrawable | store_processing_fees | provider_clearing | platform_commission | platform_fee_advances"
        char currency
    }
    ledger_transactions {
        uuid id PK
        string reference UK
        string idempotency_key UK
        string transaction_type
        timestamp posted_at
    }
    ledger_entries {
        uuid id PK
        uuid ledger_transaction_id FK
        uuid ledger_account_id FK
        string direction "debit | credit"
        bigint amount_minor "always positive"
    }
    escrow_records {
        uuid id PK
        uuid order_id FK, UK
        uuid store_id FK
        bigint amount_minor
        string status "held | released | refunded | disputed"
        timestamp release_eligible_at
    }
    withdrawal_requests {
        uuid id PK
        uuid store_id FK
        uuid requested_by_user_id FK
        string idempotency_key UK
        bigint amount_minor
        string status "requested | processing | completed | reversed | rejected"
    }
    refunds {
        uuid id PK
        uuid order_id FK
        uuid payment_transaction_id FK
        bigint amount_minor
        string status
    }
    reconciliation_records {
        uuid id PK
        uuid payment_transaction_id FK
        uuid ledger_transaction_id FK
        string status "matched | mismatch | resolved"
    }

    stores ||--|| wallets : "has"
    stores ||--o{ virtual_accounts : "mapped to"
    virtual_accounts ||--o{ virtual_account_assignments : "history"
    orders ||--o{ payment_transactions : "paid by"
    stores ||--o{ payment_transactions : "receives"
    wallets ||--|{ ledger_accounts : "derives balances from"
    ledger_transactions ||--|{ ledger_entries : "balanced entries"
    ledger_accounts ||--o{ ledger_entries : "posted to"
    orders ||--o| escrow_records : "held in"
    stores ||--o{ withdrawal_requests : "requests"
    orders ||--o{ refunds : "refunded by"
    payment_transactions ||--o{ refunds : "reversed by"
    payment_transactions ||--o{ reconciliation_records : "reconciled in"
    ledger_transactions ||--o{ reconciliation_records : "reconciled in"
```
