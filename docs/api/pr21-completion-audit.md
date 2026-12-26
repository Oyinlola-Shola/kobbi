# PR 21 completion audit

The [registered routes](registered-routes.md) are generated from Laravel registrations. The [operations guide](marketplace-operations.md) describes the main marketplace flows. Registration alone does not prove a complete workflow. This audit records the remaining gaps explicitly.

## Requirement coverage

| Area | Status | Evidence and remaining work |
| --- | --- | --- |
| Architecture and security | Implemented | CQRS, repositories, tenant checks, platform permissions, shared per-user five-per-minute throttling and PostgreSQL guards. Shared cache deployment remains an operational requirement. |
| Authentication | Partial | Registration, login, logout, verification, password reset, sessions, tokens, TOTP, devices and passkeys exist. Turnstile protects registration and login. Recovery codes and lost-authenticator recovery remain absent. |
| Users | Implemented | Owned profile, addresses, preferences, inbox and activity. Activity retention is scheduled. |
| Public catalogue | Partial | Search, comparison, Q&A moderation and verified-purchaser reviews have persistence and authorization. Product commerce-history views remain absent. |
| Discovery | Partial | Organic home, feed, categories, deals, follows and opt-in personalization exist. Sponsored placement, attribution and broader recommendations remain absent. |
| Stores | Partial | Settings, membership invitations, custom roles, verification and provider readiness exist. The selling gate remains closed while financial controls are incomplete. |
| Catalogue management | Partial | Store-scoped products, variants, collections, images, publication, questions and reviews exist. Seller commerce-history views remain absent. |
| Inventory | Implemented for checkout | Scoped adjustments, movement history and reservations exist. Checkout reserves stock atomically and verified payment consumes it. PostgreSQL concurrency coverage exists. |
| Carts and checkout | Implemented behind selling gate | Persistent store-specific carts, server pricing, address and delivery selection, idempotent order creation, reservation, cancellation and expiration. |
| Orders | Implemented for current transitions | Buyer and permission-scoped store views, dispatch, delivery and buyer receipt. Seller delivery claims alone do not release escrow. |
| Payments | Partial | Direct-charge initialization, read-only status, signed unauthenticated webhook, durable deduplication, provider verification and ledger posting exist. Platform-paid fee recovery and production reconciliation remain incomplete. |
| Wallet and ledger | Partial | Immutable balanced postings, protected balances, linked reversals, wallet and transaction reads exist. Fee settlement is required for release. |
| Virtual accounts | Partial | Permission-scoped masked reads, explicit full details and gated idempotent provisioning use BACHs. Live provisioning is unverified. |
| Withdrawals and settlements | Not implemented | Verified payout destinations, atomic withdrawal reservation, payout reconciliation and settlement statements remain required. No withdrawal execution endpoint is exposed. |
| Deliveries and disputes | Partial | Scoped delivery, buyer receipt, evidence, dispute holds and strongly authenticated seller resolution exist. Buyer resolution, refunds and independent risk holds remain absent. |
| Messaging and support | Partial | Persistent conversations, idempotent messages, monotonic read cursors, reports, blocking, support assignment, notes and status history exist. Private real-time broadcasting remains absent. |
| Notifications | Partial | Persisted owned inbox, read state, activity retention and optional queued email exist. Push delivery and broader event producers remain absent. |
| Advertising | Partial | Store-scoped campaign creation, editing, pausing and platform moderation exist. Funding, signed serving tokens, event deduplication and sponsored placement remain required. Spending is disabled. |
| Administration | Partial | Permission-scoped dashboard, user and store inspection, restrictions, moderation, verification, audit, ledger and webhook reconciliation reads exist. Withdrawal and settlement views remain absent. |

## Verification map

| Area | Main tests |
| --- | --- |
| Catalogue and stores | `Catalogue/CatalogueSearchTest.php`, `Stores/StoreManagementTest.php` |
| Checkout, payment, delivery and reviews | `Stores/CheckoutTest.php`, `Stores/PaymentWebhookTest.php` |
| Inventory | `Services/Inventory/ConcurrentStockReservationTest.php` |
| Ledger | `Services/Wallets/WalletLedgerTest.php` |
| Messaging and support | `Stores/ConversationMessagesTest.php`, `Stores/ConversationSupportTest.php` |
| Administration | `Administration/AdministrationReadTest.php`, `Administration/PlatformRestrictionsTest.php` |
| Activity and email | `Users/UserActivityTest.php`, `Users/InboxNotificationEmailTest.php` |
| Advertising | `Stores/StoreAdvertisingCampaignTest.php` |

Paths are relative to `apps/api/tests/Feature/Api/V1` except entries beginning with `Services/`, which are relative to `apps/api/tests/Feature`. Existing authentication, provider, architecture and security tests remain part of the full suite.

## Persistence and authorization

New migrations cover ledger guards, message sequences, question moderation, activity, cart price snapshots, platform restrictions, conversation support, marketplace orders, payment events, fulfilment and reviews. Store access is checked against current membership and permissions. Buyer reads use the authenticated buyer ID. Platform reads require platform permissions. Financial postings are internal and immutable after posting.

## Production boundaries

The selling gate includes an explicit financial-workflows blocker until fee recovery, refunds, withdrawals and reconciliation are implemented and verified. Enabling a configuration flag alone cannot open the gate. Virtual-account provisioning has a separate disabled-by-default flag. Provider fakes do not establish live BACHs behavior. Shared Redis, R2, mail, Turnstile and provider credentials require deployment verification.

## Delivery

The PR remains draft while required capabilities are incomplete. Check the latest pushed commit in GitHub Actions for current CI status. Local checks and hosted checks are recorded separately in the PR description.
