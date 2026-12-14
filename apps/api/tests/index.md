# API test plan

| Suite | Directory | Purpose |
| --- | --- | --- |
| Unit | `tests/Unit` | Pure classes such as `App\Types\Money` |
| Feature | `tests/Feature` | Services, repositories, HTTP endpoints, and provider adapters, using the database |
| Architecture | `tests/Architecture` | Structural rules: layers, `index.php` markers, CQRS naming, `Services` not `Modules`, `User` not `Student`, thin controllers, no comments, Laravel entry points |

## Implemented

- `Unit/Types/MoneyTest`: integer minor-unit arithmetic, currency mismatch, basis-point percentages.
- `Feature/Services/Users/*`: Users reference commands and queries.
- `Feature/Services/Stores/*`, `Feature/Api/V1/StoreTest`: authenticated draft-store creation, atomic owner membership, owner-scoped listing and spoofed ownership/status rejection; no selling or provider verification.
- `Feature/Api/V1/AuthenticatedUserTest`: Sanctum authentication on `/api/v1/users/me`.
- `Unit/Apis/Bachs/BachsAmountConverterTest`: minor units to and from BACHs decimal strings, malformed amounts and unsupported currencies rejected.
- `Feature/Apis/Bachs/BachsWebhookSignatureVerifierTest`: V2 and legacy signatures, secret rotation, tampered bodies, and stale timestamps.
- `Feature/Apis/Bachs/BachsPaymentProviderTest`: direct-charge checkout sessions on the store account with Kobbi's `platform_fee`, payment verification including processing fee and `fee_paid_by`, underpayment, refunds as the store, error mapping, missing key, and webhook parsing (HTTP faked).
- `Feature/Apis/Bachs/BachsStoreAccountProvidersTest`: store connected accounts (Kobbi covers losses), manual payout schedules, hosted onboarding, and virtual accounts (HTTP faked).
- `Feature/Apis/Bachs/BachsStoreMoneyMovementProvidersTest`: processing fee recovery from stores, refund funding to stores, the settlement wait, and store payouts (HTTP faked).
- `Architecture/SourceFileRulesTest`: no comments and no file over 250 lines.
- `Architecture/ProjectStructureTest`.

## Required when each domain is implemented

Every item needs real tests, written together with the code that implements it.

| Business rule | Service | Required tests |
| --- | --- | --- |
| User and store relationships | Stores, StoreMembers | A User can own several stores and be a member of several; the owner membership is created with the store |
| Store membership permissions | StoreMembers | Each role is allowed or denied per permission |
| Cross-store access rejection | All store-owned services | Members of store A get 404 or 403 on store B products, orders, wallet, and campaigns |
| Product ownership | Products | Cannot update or publish another store's product |
| Mixed-store checkout rejection | Checkouts | A cart containing another store's variant is rejected with `MIXED_STORE_CHECKOUT_REJECTED`; the database rejects a cross-store order item (PostgreSQL) |
| Order creation | Checkouts, Orders | Prices recalculated on the server, snapshots stored, stock reserved, idempotent replay |
| Payment webhook verification | Payments | An invalid signature gets 400 and no state change |
| Duplicate webhook protection | Payments | The same provider event processed twice gives one ledger posting |
| Wallet ledger consistency | Wallets | Unbalanced postings are rejected; entries are immutable; reversal entries correct mistakes |
| Locked and withdrawable separation | Wallets, Escrow | A verified payment credits only the locked balance |
| Escrow release eligibility | Escrow, OrderReceipts | Released only after receipt confirmation or the enabled fallback policy, with no dispute |
| Withdrawal protection | Withdrawals | Withdrawals above the withdrawable amount are rejected even when locked funds exist; concurrent requests cannot overdraw |
| Advertising campaign authorization | AdCampaigns | `advertising.manage` is required; another store's product cannot be promoted |
| Product ranking eligibility | ProductRanking, Discovery | Ineligible stores and products and out-of-stock items are excluded; sponsored items are labelled and kept out of organic results |
