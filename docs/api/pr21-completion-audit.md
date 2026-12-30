# PR 21 completion audit

The [capability evidence](capability-evidence.md) maps schema, authorization and tests to the requested areas. The [route inventory](registered-routes.md) records actual Laravel registrations. The [operations guide](marketplace-operations.md), [financial workflows](financial-workflows.md) and [advertising and real-time guide](advertising-and-realtime.md) describe contracts and gates. Registration alone does not establish production readiness.

## Requirement coverage

| Area | Status | Evidence and remaining boundary |
| --- | --- | --- |
| Architecture and security | Implemented | CQRS, repository contracts, current permission checks, tenant isolation and a shared five-per-minute authenticated user budget. Shared cache deployment is required. |
| Authentication | Partial | Registration, login, logout, verification, reset, sessions, tokens, TOTP, devices and passkeys exist. Turnstile protects registration and login. Recovery codes and lost-authenticator recovery remain absent. |
| Users | Implemented | Owned profile, addresses, preferences, inbox and retained activity. |
| Public catalogue | Implemented | Search, comparison, Q&A moderation, verified-purchaser reviews and permission-scoped seller product commerce history. |
| Discovery | Implemented for current scope | Organic home, feed, categories, deals, follows and opt-in personalization. Separate sponsored rails use approved funded campaigns and verifiable serving tokens. Serving defaults off. |
| Stores | Implemented behind gates | Settings, membership invitations, roles, verification, provider readiness and selling eligibility. Live provider acceptance remains required. |
| Catalogue management | Implemented | Store-scoped products, variants, collections, images, publication, questions, reviews and commerce history. |
| Inventory | Implemented | Scoped adjustments, movement history, reservations and verified-payment consumption. Concurrent PostgreSQL reservations are tested. |
| Carts and checkout | Implemented behind selling gate | Persistent store-specific carts, server pricing, address and delivery selection, idempotent order creation, reservation, cancellation and expiration. |
| Orders and fulfilment | Implemented | Buyer and permission-scoped store views, dispatch, delivery, tracking and buyer receipt. Delivery alone never releases escrow. |
| Payments | Implemented behind gates | Platform escrow initialization, read-only status, signed webhook ingestion, deduplication, verified ledger posting and transfer reconciliation. Historical direct charges remain supported. Scheduled platform escrow balance snapshots and a funded-balance gate are implemented. Live reconciliation remains unverified. |
| Wallet and ledger | Implemented | Immutable balanced postings, protected balances, linked reversals, wallet and transaction reads and conditional escrow release. |
| Virtual accounts | Implemented behind gate | Masked reads and separately authorized sensitive details. Provisioning requires provider capability and explicit enablement. |
| Withdrawals and settlements | Implemented behind gates | Verified destinations, atomic withdrawal reservation, payout reconciliation, fee adjustment and ledger-backed settlement reads. Uncertain submissions retain funds pending reconciliation. |
| Disputes and risk | Partial | Seller and full buyer resolutions, verified refund funding, evidence and independent risk holds exist. Partial refunds and automated resolution of provider mismatches are absent. |
| Messaging and support | Implemented with deployment dependency | Persistent messages, monotonic cursors, reports, blocking, support assignment, notes and private Reverb events after commit. Live socket delivery and reconnect require deployment verification. |
| Notifications | Implemented for requested delivery | Owned inbox, read state, activity retention and optional queued email respecting preferences. Security mail remains independent. |
| Advertising | Partial for platform billing | Moderation, wallet and verified external funding, signed serving tokens, deduplicated billable events and ledger postings exist. Unused external funding remains prepaid. Deployment abuse monitoring and approved pricing are required. |
| Store billing | Partial | Configurable opening fees and monthly USD subscriptions use verified platform checkout and ledger postings. Live acceptance remains outstanding. See [store billing](../payments/store-billing.md). |
| Administration | Implemented | Permission-scoped dashboards, inspection, restrictions, moderation, verification, audit, finance views and superadmin-controlled administrator creation and grants. |

## Verification map

| Area | Main tests |
| --- | --- |
| Catalogue and stores | `Catalogue/CatalogueSearchTest.php`, `Stores/StoreManagementTest.php` |
| Checkout and payments | `Stores/CheckoutTest.php`, `Stores/PaymentWebhookTest.php`, `Services/Payments/FinancialWorkflowTest.php` |
| Inventory and ledger | `Services/Inventory/ConcurrentStockReservationTest.php`, `Services/Wallets/WalletLedgerTest.php` |
| Withdrawals | `Stores/StoreWithdrawalTest.php` |
| Messaging and support | `Stores/ConversationMessagesTest.php`, `Stores/ConversationSupportTest.php` |
| Administration | `Administration/AdministrationReadTest.php`, `Administration/PlatformRestrictionsTest.php` |
| Activity and email | `Users/UserActivityTest.php`, `Users/InboxNotificationEmailTest.php` |
| Advertising | `Stores/StoreAdvertisingCampaignTest.php` |

Paths beginning with `Services/` are relative to `apps/api/tests/Feature`. Other paths are relative to `apps/api/tests/Feature/Api/V1`. Authentication, provider adapters, strict throttling and architecture have separate tests.

## Production boundaries

Selling requires provider readiness, manual payouts, configured payment collection, withdrawal limits and the explicit `FINANCIAL_WORKFLOWS_VERIFIED` attestation. Set the attestation only after live financial validation. Virtual accounts and advertising have separate disabled-by-default gates. Shared Redis, R2, mail, Turnstile, Reverb, workers, scheduler and BACHs credentials require deployment verification. Fake-provider tests cannot establish live acceptance.

Provider dispute events block release and new refund submissions. Provider dispute status reconciliation is implemented. Evidence submission and negative-balance accounting remain incomplete. See the [Connect review](../payments/bachs-connect-review.md). Provider mismatches and unresolved submissions require operator investigation. Never retry an uncertain payout or refund blindly. PR #21 was merged into main as `6c69c46` after its required checks passed. Production verification remains a separate deployment gate.

## Remaining API work

| Capability | Status | Remaining work |
| --- | --- | --- |
| Authenticator recovery | Planned | Add single-use recovery codes and a verified lost-authenticator recovery flow. |
| Provider disputes | Partial | Add provider evidence submission and complete negative-balance accounting. Existing provider disputes block release. |
| Refunds | Partial | Partial refunds and post-release recovery are unsupported. Add only after provider behavior and balanced accounting are verified. |
| Advertising refunds | Planned | Add verified refunds of unused externally funded prepaid balances. Wallet-funded unspent budgets can already be returned. |
| Push notifications | Planned | Add device registration, provider delivery and retry handling. Inbox and optional email are available. |
| Automatic receipt confirmation | Disabled | Buyer confirmation is required. Add only after explicit configuration and tests establish safe release conditions. |

Live provider acceptance, shared cache and queue operation, real-time delivery, and production credentials remain deployment verification tasks. The current implementation and its tests do not establish those results.

## PostgreSQL verification

The merged application was tested in an isolated PHP 8.5.11 container against PostgreSQL 17 with process control enabled. All 294 tests passed with 6,652 assertions and no skipped tests. The concurrent checkout and stock reservation tests both executed successfully. A focused store-management run also verifies that staff cannot delegate permissions they lack, alter privileged roles, remove the owner or access platform administration. A fresh migration and API route listing also succeeded. The API reference validator compares all 200 registered routes with the endpoint reference and checks linked source files. Provider tests use fakes and do not establish live BACHs acceptance.
