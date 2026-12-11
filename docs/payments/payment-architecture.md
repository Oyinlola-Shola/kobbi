# Payment architecture

Diagram: [payment-flow.mmd](../diagrams/payment-flow.mmd). Provider documentation: <https://docs.bachs.io> (index at `https://docs.bachs.io/llms.txt`).

Kobbi uses **BACHs** with **Connect** in the hold-then-release shape BACHs documents for escrow platforms (`build/use-cases/escrow`):

1. Every store gets a BACHs **connected account** (sub account) that receives money but does not take payments itself.
2. Buyers pay **Kobbi's platform account** through a checkout session, with no `transfer_data` and no `X-Account-Id`. The charge belongs to Kobbi and lands in Kobbi's balance.
3. Kobbi holds the money until the escrow release rules are met, then sends the seller's share to the store's connected account with `POST /v1/transfers`. The commission is whatever Kobbi does not transfer.
4. The store withdraws with a payout made as the store's account (`POST /v1/payouts` with `X-Account-Id`).

Destination charges (`transfer_data.destination`) are **never** used, because they pay the seller automatically on settlement and leave nothing to hold.

## Components

| Component | Location | BACHs API |
| --- | --- | --- |
| `BachsApiClient` | `app/Apis/Bachs/` | Bearer secret key, JSON, `Idempotency-Key`, `X-Account-Id`, error envelope (`error_code`, `detail`) |
| `BachsPaymentProvider` implements `PaymentProviderInterface` | `app/Apis/Bachs/` | `POST /v1/checkout-sessions` (pure `pricing` checkout), `GET /v1/payments/{charge_id}`, `POST /v1/refunds`, webhook parsing |
| `BachsWebhookSignatureVerifier` | `app/Apis/Bachs/` | `X-Bachs-Signature-V2` (`t=…,v1=…`), falling back to `X-Bachs-Signature` and `X-Bachs-Timestamp` |
| `BachsConnectedAccountProvider` implements `ConnectedAccountProviderInterface` | `app/Apis/Bachs/` | `POST /v1/accounts`, `POST /v1/accounts/{id}/account-links` (hosted onboarding) |
| `BachsVirtualAccountProvider` implements `VirtualAccountProviderInterface` | `app/Apis/Bachs/` | `POST /v1/virtual-accounts`, `GET /v1/virtual-accounts?currency=NGN` as the store account |
| `BachsFundsTransferProvider` implements `FundsTransferProviderInterface` | `app/Apis/Bachs/` | `POST /v1/transfers` (escrow release) |
| `BachsPayoutProvider` implements `PayoutProviderInterface` | `app/Apis/Bachs/` | `POST /v1/payouts` as the store account (withdrawals) |
| `BachsAmountConverter` | `app/Apis/Bachs/` | Converts Kobbi integer minor units to and from BACHs decimal strings |
| Configuration | `config/payments.php`, `app/Configs/PaymentConfiguration.php` | `BACHS_API_BASE_URL`, `BACHS_SECRET_KEY`, `BACHS_WEBHOOK_SECRET`, timeout, signature tolerance |

The contracts live in `app/Interfaces`. The Payments, Escrow, Withdrawals, Refunds, and VirtualAccounts services depend only on those contracts.

## Money at the provider boundary

BACHs sends and expects amounts as decimal strings in the major unit (`"1500.50"`), never as minor units. Kobbi keeps integer minor units everywhere else. `BachsAmountConverter` is the only place that converts, and it rejects malformed amounts and any currency without a configured minor-unit factor. Only `NGN` and `USD` are enabled. Add a currency there only after confirming its precision.

## Environments

| Environment | Base URL | Key prefix |
| --- | --- | --- |
| Sandbox | `https://sandbox-api.bachs.io` (default) | `sk_sandbox_` |
| Production | `https://api.bachs.io` | `sk_live_` |

The secret key is server-side only. Missing `BACHS_SECRET_KEY` makes every call fail with `PAYMENT_PROVIDER_NOT_CONFIGURED`. Missing `BACHS_WEBHOOK_SECRET` makes every webhook fail verification.

## Rules

1. **Initialization changes no balances.** `initializePayment` creates a checkout session (`reference` = Kobbi payment reference, `metadata` = order and store ids, `Idempotency-Key` = `kobbi-payment-<reference>`) and returns the hosted `checkout_url`.
2. **The client is not proof.** The `success_url` redirect only triggers a status refresh.
3. **Webhooks are verified on the raw body.** HMAC-SHA256 over `"{timestamp}.{raw_body}"` with the endpoint's signing secret, constant-time comparison, any matching `v1` value accepted (secret rotation), and a 300-second timestamp tolerance. An invalid signature gets `400`, which BACHs treats as a refusal and does not retry.
4. **Store first, process later.** Store the event and return `2xx` within 10 seconds. Processing runs on the queue, and a processing failure returns `5xx` so BACHs retries (up to 5 tries over about 80 minutes).
5. **Deduplicate by event `id`.** Delivery is at-least-once and unordered. `payment_webhook_events (provider, provider_event_id)` is unique, and older events never overwrite newer state (compare `created_at`).
6. **Payments are verified with the provider.** On `checkout.completed` with `payment_status: paid`, Kobbi reads `GET /v1/payments/{charge_id}`. Only `succeeded` (or `accepted`) with an `amount_paid` equal to the order total, in the order currency and with the order's `reference`, is posted to the ledger. Underpaid, overpaid, or mismatched charges create a `reconciliation_records` row and are never posted automatically.
7. **Idempotency keys** are derived from Kobbi references (`kobbi-payment-…`, `kobbi-refund-…`, `kobbi-transfer-…`, `kobbi-payout-…`, `kobbi-store-account-<storeId>`). BACHs caches successful responses for 24 hours. A timeout or `5xx` (`hasUncertainOutcome()`) is never treated as failure: read the resource's state before retrying.
8. **Escrow release waits for settlement.** Transfers draw on `available_balance`. A transfer before the charge settles returns `INSUFFICIENT_BALANCE`, which the adapter raises as `PaymentProviderFundsNotYetSettledException` so the release job retries later. NGN settles immediately and USD cards take two days.
9. **Refunds** use `POST /v1/refunds` with the charge id. Refunds and disputes always debit Kobbi's platform balance, even after release.
10. **No card data** is ever handled by Kobbi.

## Store virtual accounts

BACHs issues **one permanent NGN account number per account**, including per connected account. Money sent to a store's number lands in **that store's own balance**, which bypasses Kobbi's escrow. Therefore:

- Buyer order payments always go through platform-owned checkout sessions. The bank-transfer method on a checkout gives the buyer a fresh account number for that order, valid for 30 minutes, tied to the `reference`.
- A store's dedicated virtual account (created as the store account after its `ngn_virtual_accounts` capability is active) is shown to the store as **its own receiving account**. Kobbi does not present it to buyers for order payments.
- The capability requires the store representative's name and BVN. Kobbi collects them through BACHs **hosted onboarding links** and never stores the BVN.

## Platform configuration required at BACHs

- [ ] Account verified and Connect enabled (become a platform).
- [ ] **Automatic payouts turned off on the platform balance**, so held escrow money is never paid out with Kobbi's earnings.
- [ ] Webhook endpoint `https://<api-host>/api/v1/webhooks/payments/bachs` with `event_source: all`, subscribed to `checkout.completed`, `checkout.expired`, `collection.succeeded`, `collection.failed`, `collection.underpaid`, `refund.paid`, `refund.failed`, `dispute.created`, `dispute.updated`, `transfer.created`, `payout.paid`, `payout.failed`, `account.updated`, `capability.updated`.
- [ ] API key scopes include checkout, payments, refunds, transfers, payouts, accounts, and `virtual_accounts:read` and `virtual_accounts:write`.
- [ ] Kobbi keeps its own total of held funds per currency and never withdraws the platform balance below it.

## Open items to confirm with BACHs

| Item | Why it matters |
| --- | --- |
| Whether stores need `platform_transfers` explicitly, or get it with `payouts` | Escrow release transfers fail with `FORBIDDEN` without it |
| Payout destination onboarding for stores (`payout_destination` account links) | Withdrawals need a `pd_…` destination |
| Processing fee bearer on refunds (`fee_bearer`) | Who absorbs fees on buyer refunds |
| Supported currencies beyond NGN and USD for Kobbi | `BachsAmountConverter` allow-list |
