# Payment architecture

## Implementation status

Connected-account onboarding, direct charges, signed webhook ingestion, verified ledger posting, fee recovery, full refunds and payout reconciliation are implemented behind operational gates. Live provider acceptance remains unverified. See [financial workflows](../api/financial-workflows.md) and the [completion audit](../api/pr21-completion-audit.md).

See the [BACHs Connect and escrow review](bachs-connect-review.md) for the distinction between the provider escrow guide and Kobbi’s direct-charge controls.

Diagram: [payment-flow.md](../diagrams/payment-flow.md). Provider documentation: <https://docs.bachs.io> (index at `https://docs.bachs.io/llms.txt`).

Kobbi uses **BACHs Connect**. Every store is a BACHs **connected account** that takes its own payments through **direct charges**, so the store is the merchant of record and BACHs processing fees are borne by the store. Kobbi is the platform: it takes its commission as a `platform_fee`, covers the store accounts' losses, and in return controls their payouts. That control is what makes escrow possible.

## Connect setup per store

BACHs calls this setup "the account takes the payment, you cover its losses" (`connect/reference/setups`).

| Setting on `POST /v1/accounts` | Value | Why |
| --- | --- | --- |
| `responsibilities.losses.collector` | `platform` | Kobbi controls the store's money: it can set payout timing and move money out of the store's account |
| `responsibilities.fees.collector` | `platform` | Required by BACHs whenever the platform covers losses (`platform_losses_need_platform_fees`). Kobbi recovers the fee from the store; see below |
| `dashboard` | `express` | BACHs collects the store's identity details on its hosted onboarding page. Kobbi never stores a BVN. Dashboard money switches (`manual_payouts`, `payout_schedule`, `change_payout_destination`, `refunds`) stay off |
| `capabilities` | `ngn_card_payments`, `ngn_bank_transfer_payments`, `ngn_virtual_accounts` | `payouts` and `platform_transfers` come with them |

Onboarding configures and checks the store's NGN payout schedule as `manual` (`POST /v1/balance_settings` as the store), so **nothing leaves a store's balance unless Kobbi creates the payout**.

## Who pays what

| Amount | Paid by | Mechanism |
| --- | --- | --- |
| Item price | Buyer | Direct charge on the store account (`customer_bears_fee: false`, so the buyer pays only the price) |
| Kobbi commission | Store | `platform_fee` on the checkout. BACHs moves it to Kobbi's balance when the charge settles |
| BACHs processing fee | **Store** | BACHs reports it per charge (`fees.amount`) and reports who paid it (`fee_paid_by`). If Kobbi's balance paid it (`platform`), Kobbi transfers that amount back from the store's account (`POST /v1/transfers` as the store, `destination: "self"`) before releasing escrow. If BACHs fell back to taking it from the charge (`merchant`), the store has already paid it |
| Payout fee | Store | Charged on top of each withdrawal (`total_debited`) |

Kobbi never computes the processing fee. It reads the fee after settlement, because rates differ by payment method and account (`connect/processing-fees`).

## Components

| Component | Location | BACHs API |
| --- | --- | --- |
| `BachsApiClient` | `app/Apis/Bachs/` | Bearer secret key, JSON, `Idempotency-Key`, `X-Account-Id`, error envelope (`error_code`, `detail`) |
| `BachsPaymentProvider` implements `PaymentProviderInterface` | `app/Apis/Bachs/` | `POST /v1/checkout-sessions` as the store (direct charge, `pricing`, `platform_fee`), `GET /v1/payments/{charge_id}` as the store, `POST /v1/refunds` as the store |
| `BachsPaymentReader` | `app/Apis/Bachs/` | Reads status, amount paid, `platform_fee`, `fees`, `fee_paid_by` |
| `BachsWebhookSignatureVerifier`, `BachsWebhookEventParser` | `app/Apis/Bachs/` | `X-Bachs-Signature-V2` (`t=…,v1=…`) with a legacy-header fallback, and the event envelope |
| `BachsConnectedAccountProvider` implements `ConnectedAccountProviderInterface` | `app/Apis/Bachs/` | `POST /v1/accounts`, `POST /v1/accounts/{id}/account-links`, `POST /v1/balance_settings` |
| `BachsVirtualAccountProvider` implements `VirtualAccountProviderInterface` | `app/Apis/Bachs/` | `POST` and `GET /v1/virtual-accounts` as the store |
| `BachsFundsTransferProvider` implements `FundsTransferProviderInterface` | `app/Apis/Bachs/` | `POST /v1/transfers`: store → Kobbi (fee recovery) and Kobbi → store (refund funding) |
| `BachsPayoutProvider` implements `PayoutProviderInterface` | `app/Apis/Bachs/` | `POST /v1/payouts` as the store (withdrawals) |
| `BachsAmountConverter` | `app/Apis/Bachs/` | Kobbi integer minor units to and from BACHs decimal strings |
| Configuration | `config/payments.php`, `app/Configs/PaymentConfiguration.php` | `BACHS_API_BASE_URL`, `BACHS_SECRET_KEY`, `BACHS_WEBHOOK_SECRET`, timeout, signature tolerance |

Destination charges (`transfer_data`) are never used. They make Kobbi the merchant of record and take BACHs' fee out of Kobbi's cut.

The connected-account adapter is not a seller onboarding feature by itself.
Store account persistence, owner authorization and live capability checks are implemented.
Payment webhooks are verified and reconciled. Unresolved onboarding claims require operator reconciliation. See
[seller onboarding and verification](seller-onboarding.md) for the current
boundary and safe implementation sequence.

## Money at the provider boundary

BACHs sends and expects decimal strings in the major unit (`"1500.50"`). Kobbi keeps integer minor units everywhere else. `BachsAmountConverter` is the only converter. It rejects malformed amounts and any currency other than the enabled `NGN` and `USD`.

## Environments

| Environment | Base URL | Key prefix |
| --- | --- | --- |
| Sandbox | `https://sandbox-api.bachs.io` (default) | `sk_sandbox_` |
| Production | `https://api.bachs.io` | `sk_live_` |

Sandbox settles immediately, so the gap between a charge succeeding and the fee being known (`fee_paid_by` stays `null` until settlement) only appears in live mode.

## Rules

1. **Initialization changes no balances.** The checkout `reference` is the Kobbi payment reference, `metadata` carries the order and store ids, and the `Idempotency-Key` is `kobbi-payment-<reference>`.
2. **The client is not proof.** The `success_url` redirect only triggers a status refresh.
3. **Webhooks are verified on the raw body.** HMAC-SHA256 over `"{timestamp}.{raw_body}"`, constant-time comparison, any matching `v1` accepted (secret rotation), and a 300-second tolerance. An invalid signature gets `400`, which BACHs does not retry. Direct-charge events come from the store account, so the endpoint uses `event_source: all`, and the store is identified by the event's `account` field.
4. **Store first, process later.** Return `2xx` within 10 seconds and process on the queue. A failed durable inbox write must return `5xx` so BACHs retries.
5. **Deduplicate by event `id`.** Delivery is at-least-once and unordered.
6. **Payments are verified with the provider.** On `checkout.completed` with `payment_status: paid`, read `GET /v1/payments/{charge_id}` as the store. Only `succeeded` or `accepted`, with `amount_paid` equal to the order total and a matching currency and `reference`, is posted to the ledger. Anything else goes to reconciliation.
7. **Idempotency keys** derive from persisted Kobbi references. A timeout or `5xx` (`hasUncertainOutcome()`) is never treated as failure: reconcile the resource's state before retrying. Client command keys and provider-call keys follow the [idempotency architecture](../architecture/idempotency-architecture.md); the official BACHs idempotency guide governs provider retries.
8. **Settlement gates fee recovery and release.** Escrow release requires `fee_paid_by` to be known. A transfer or payout before funds settle returns `INSUFFICIENT_BALANCE`, raised as `PaymentProviderFundsNotYetSettledException`, and the job retries later.
9. **Refunds are issued as the store**, because the charge is the store's. BACHs does not return the platform fee or the processing fee on a refund. Before a full refund of an escrowed order, Kobbi sends its commission back to the store's account (`sendFundsFromPlatformToStore`) so the store's balance can fund the full amount.
10. **No card data** is ever handled by Kobbi.

## Store virtual accounts

BACHs issues one permanent NGN account number per connected account. Deposits to it become payments in the store's balance, but carry no order reference. Kobbi therefore shows the number to the store as its own receiving account and never asks buyers to use it for orders. A buyer who chooses bank transfer at checkout gets a fresh number for that order from the checkout session. The `ngn_virtual_accounts` capability needs the store representative's name and BVN, which are collected on BACHs' hosted onboarding page.

## Platform configuration required at BACHs

- [ ] Account verified and Connect enabled (become a platform).
- [ ] Kobbi's platform balance keeps enough funds to cover processing fees before they are recovered (otherwise BACHs silently falls back to taking them from the charge, which is also acceptable; `fee_paid_by` records which happened).
- [ ] Webhook endpoint `https://<api-host>/api/v1/webhooks/payments/bachs` with `event_source: all`, subscribed to `checkout.completed`, `checkout.expired`, `collection.succeeded`, `collection.failed`, `collection.underpaid`, `refund.paid`, `refund.failed`, `dispute.created`, `dispute.updated`, `transfer.created`, `payout.paid`, `payout.failed`, `account.updated`, `capability.updated`.
- [ ] API key scopes for checkout, payments, refunds, transfers, payouts, balance settings, connected accounts, and virtual accounts.

## Open items to confirm with BACHs

| Item | Why it matters |
| --- | --- |
| Refund `fee_bearer` behaviour on direct charges | Whether refund fees fall on the store or the buyer |
| Card payment capability for USD (`usd_card_payments`) | Only NGN methods are requested today |
| Dispute fees on store accounts | They debit the store's balance; Kobbi covers any shortfall as the loss collector |

## Current implementation boundary

The selling gate requires explicit financial verification, configured payment and withdrawal controls, and current store readiness. See the [completion audit](../api/pr21-completion-audit.md).
