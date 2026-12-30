# Financial workflows

All paths are relative to `/api/v1`. Protected requests use the authenticated user and share the five-request-per-minute budget. Amounts are integer minor units with an explicit currency. Financial writes use immutable balanced ledger postings. Read the [payment architecture](../payments/payment-architecture.md) and [escrow design](../payments/escrow-and-settlement.md) before enabling execution.

## Payments and fees

- `POST /payments` takes `orderId` and an `Idempotency-Key`. The buyer owns the order. Initialization creates a BACHs platform-owned checkout and returns checkout information without posting a successful payment.
- `GET /payments/{paymentId}` returns the buyer's stored status without changing it.
- `POST /webhooks/payments/bachs` accepts a raw signed BACHs body without authentication. Signature verification, IP throttling and durable event deduplication precede asynchronous provider verification. Redirects never prove payment.
- The scheduled fee reconciliation reads the settled charge. New orders record processing fees as platform expense. Historical direct charges retain fee recovery. An uncertain release transfer is reconciled by reference and is never blindly resubmitted.

- An expired checkout is verified with BACHs before releasing stock. An in-flight or unknown charge remains reserved until local expiry. Late successful payments after local expiry enter review.
- `GET /administration/escrow-balances` requires `finance.read`. It returns cursor-paginated balance snapshots with held, available, pending and reserve amounts in minor units, coverage status and creation time. Missing provider balances are recorded as unavailable. The scheduled `escrow:reconcile-balances` command runs every five minutes.

## Wallets and payouts

- `GET /stores/{storeId}/wallet` and `GET /stores/{storeId}/wallet/transactions` require `finance.view`. Locked, withdrawable and pending funds remain separate.
- `GET /stores/{storeId}/virtual-accounts` requires `finance.view` and masks account numbers. `details=1` requires `finance.manage`. POST to the same path requires `finance.manage`, provider capability and the provisioning gate.
- `GET /stores/{storeId}/withdrawals` requires `finance.view`. POST requires `finance.withdraw`, `Idempotency-Key`, `amountMinor`, `currency`, `destinationId`, `password` and a configured authenticator `code`. The destination must belong to the connected account and be usable.
- The request reserves the amount from withdrawable funds under a store lock. The platform pays payout fees. Daily and per-request limits apply. The scheduled worker verifies manual payout controls and destination again before submitting. A verified failure reverses the reservation. A verified completion posts the actual fee as a platform expense. Uncertain submissions are looked up by reference without resubmission. Mismatches enter review and retain the reserve.
- `GET /stores/{storeId}/settlements` requires `finance.view`. The response contains ledger-backed released amounts, commission, processing fee and transaction identifiers. `GET /administration/settlements`, `GET /administration/withdrawals` and `GET /administration/ledger/transactions` require `finance.read`. These are read-only views.

## Disputes and holds

- `POST /orders/{orderId}/receipt-confirmation` is buyer-only. Seller delivery alone never releases funds.
- `GET|POST /orders/{orderId}/disputes` reads or opens the buyer's dispute. POST accepts `reason`. Evidence is attached through `POST /orders/{orderId}/disputes/{disputeId}/evidence` with a private `mediaFileId`.
- `GET /administration/disputes` and its detail require `disputes.review`. POST to `/administration/disputes/{disputeId}/resolution` requires `disputes.resolve`, a reason and strong authentication. Seller resolution returns the hold to locked funds. Buyer resolution initiates a full refund through the platform account for new orders, or the historical store account for direct charges. Partial refunds are unsupported.
- `GET /orders/{orderId}/refunds` returns the buyer's refund status. Refunds are reconciled asynchronously. Provider mismatches and uncertain outcomes require investigation before any manual action.
- `POST /administration/orders/{orderId}/risk-holds` and `POST /administration/orders/{orderId}/risk-holds/release` require `risk.manage`, a reason, password and configured authenticator. Active holds block escrow release.

## Operational gates

Configure `BACHS_PLATFORM_ACCOUNT_REFERENCE`, BACHs credentials, webhook secret, checkout URLs, durable queue and scheduler. Set `WITHDRAWALS_ENABLED` only with positive `WITHDRAWALS_MAXIMUM_REQUEST_MINOR` and `WITHDRAWALS_DAILY_LIMIT_MINOR`. Set `FINANCIAL_WORKFLOWS_VERIFIED` only after live reconciliation, refund and payout controls have been validated. Payment collection also requires `COMMERCE_PAYMENT_COLLECTION_ENABLED` and store readiness. Virtual accounts have their own gate. Default settings fail closed.

Provider fakes do not prove live account capabilities or settlement behavior. Operators must investigate review and unresolved submissions with the provider before making corrective ledger entries. Corrections use linked reversals.

The finance-authorized reconciliation view includes pending and review events and unresolved provider disputes. It exposes provider references and verified dispute status without evidence payloads. A verified win clears the provider hold; independent order holds still apply.

## Platform escrow balance observations

GET `/administration/escrow-balances` requires `finance.read`. It returns recorded platform balance observations, with `data` and `nextCursor`. Optional `perPage` is bounded by the administration pagination limits and `cursor` is a cursor string. Each observation includes currency, held, available, pending and reserve minor units, status and creation time. Unavailable provider amounts are null. This is a read-only view. The scheduled reconciliation process creates observations and the selling gate checks their freshness. The endpoint never releases escrow or initiates a payout.
