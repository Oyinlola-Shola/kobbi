```mermaid
sequenceDiagram
    autonumber
    actor Seller as Store owner
    actor Buyer
    participant Client as Web or mobile client
    box rgb(235, 245, 255) Kobbi (Laravel API on VPS)
        participant VirtualAccounts as VirtualAccounts service
        participant Checkouts as Checkouts service
        participant Payments as Payments service
        participant Webhook as Payment webhook endpoint
        participant Reconciliation as Reconciliation service
        participant Ledger as Wallets and ledger
        participant Database as PostgreSQL
        participant Redis as Redis (locks)
    end
    box rgb(255, 243, 230) BACHs (external provider)
        participant BachsAdapter as BACHs adapter (Kobbi code)
        participant Bachs as BACHs API
    end

    rect rgb(245, 245, 245)
        Note over Seller, Bachs: A. Store becomes a BACHs Connect account (Kobbi covers losses, payouts manual)
        Seller->>Client: Create store
        Client->>VirtualAccounts: Store created (StoreCreated event)
        VirtualAccounts->>BachsAdapter: createStoreConnectedAccount() and createStoreOnboardingLink()
        BachsAdapter->>Bachs: POST /v1/accounts (losses and fees collector platform, express dashboard), account-links, POST /v1/balance_settings interval manual
        Bachs-->>Client: Hosted onboarding: owner submits identity, BVN, payout destination (Kobbi never stores BVN)
        Bachs->>Webhook: capability.updated (ngn_virtual_accounts active)
        VirtualAccounts->>BachsAdapter: provisionStoreVirtualAccount() as X-Account-Id = store account
        BachsAdapter->>Bachs: POST /v1/virtual-accounts {currency: NGN}
        Bachs-->>BachsAdapter: va_ id, account number, bank, account name
        VirtualAccounts->>Database: virtual_accounts (store_id, provider_reference, status)
        Note over VirtualAccounts, Bachs: The store's own receiving number. Deposits carry no order reference,<br/>so buyers pay orders through checkout sessions instead
    end

    rect rgb(245, 245, 245)
        Note over Buyer, Bachs: B. Direct charge on the store's Connect account
        Buyer->>Client: Check out one store cart
        Client->>Checkouts: POST /api/v1/checkout (Idempotency-Key)
        Checkouts->>Database: Create order for exactly one store (status: awaiting_payment)
        Checkouts->>Payments: initializeOrderPayment(order)
        Payments->>Database: payment_transactions (reference, amount_minor, status: initialized)
        Payments->>BachsAdapter: initializePayment()
        BachsAdapter->>Bachs: POST /v1/checkout-sessions, X-Account-Id store, platform_fee commission, customer_bears_fee false
        Bachs-->>BachsAdapter: checkout_id and hosted checkout_url
        Payments-->>Client: Redirect to checkout_url (no balance change yet)
        Buyer->>Bachs: Pays by card, bank transfer (per-order number), or mobile money
        Bachs-->>Client: Redirect to success_url (only triggers a status refresh)
    end

    rect rgb(255, 250, 235)
        Note over Bachs, Redis: C. Provider-side event and Kobbi-side verification
        Bachs->>Webhook: Webhook event from the store account (signed, event_source all)
        Webhook->>Webhook: Verify X-Bachs-Signature-V2 HMAC-SHA256 on raw body, 300s tolerance
        alt Signature invalid
            Webhook-->>Bachs: 400 (not retried) and security audit log entry
        else Signature valid
            Webhook->>Database: Store raw event in payment_webhook_events (unique event id)
            Webhook-->>Bachs: 200 within 10 seconds (5xx if storing fails, so BACHs retries)
            Webhook->>Payments: Queue verifyProviderPaymentEvent job
            Payments->>Redis: Acquire lock on payment reference
            Payments->>Database: Idempotency check: already processed?
            alt Duplicate event
                Payments->>Payments: Ignore and record duplicate
            else New event
                Payments->>BachsAdapter: verifyPaymentTransaction(charge id from checkout.completed)
                BachsAdapter->>Bachs: GET /v1/payments/{charge_id} with X-Account-Id store
                Bachs-->>BachsAdapter: status, amount_paid, currency, reference, platform_fee
                Payments->>Reconciliation: reconcileVerifiedPayment(amount_paid, currency, reference, order)
                alt Not succeeded, underpaid, overpaid, or reference mismatch
                    Reconciliation->>Database: reconciliation_records (status: mismatch) and alert administrators
                else Match
                    Reconciliation->>Ledger: postVerifiedBuyerPaymentToLedger()
                    Ledger->>Database: BEGIN · balanced ledger entries · COMMIT
                    Note right of Ledger: Debit provider clearing (store BACHs balance)<br/>Credit store locked (gross minus commission)<br/>Credit platform commission
                    Ledger->>Database: Order status: paid · escrow_records: held
                end
            end
            Payments->>Redis: Release lock
        end
    end

    rect rgb(240, 250, 240)
        Note over Payments, Bachs: D. After settlement: processing fee is always the store's
        Payments->>BachsAdapter: verifyPaymentTransaction() once settled
        BachsAdapter->>Bachs: GET /v1/payments/{charge_id} with X-Account-Id store
        Bachs-->>BachsAdapter: fees.amount and fee_paid_by
        Payments->>Ledger: Record store processing fee (store locked to store processing fees)
        opt fee_paid_by is platform (Kobbi balance advanced it)
            Payments->>BachsAdapter: recoverFundsFromStoreToPlatform(fee)
            BachsAdapter->>Bachs: POST /v1/transfers, X-Account-Id store, destination self
            Payments->>Ledger: Record fee recovered from store
        end
    end

    Note over Client, Ledger: The client's "payment successful" screen never changes balances. Only verified, reconciled provider transactions do.
```
