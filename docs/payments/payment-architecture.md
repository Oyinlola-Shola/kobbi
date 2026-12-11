# Payment architecture

Diagram: [payment-flow.mmd](../diagrams/payment-flow.mmd)

Kobbi uses **BACHs** as its payment provider. At bootstrap time, no official BACHs API documentation or credentials had been supplied. The integration is therefore a **contract plus an explicitly unconfigured adapter**. No BACHs endpoint, request format, or signature algorithm has been invented.

## Components

| Component | Location | Status |
| --- | --- | --- |
| `PaymentProviderInterface` | `app/Interfaces/PaymentProviderInterface.php` | Defined |
| `VirtualAccountProviderInterface` | `app/Interfaces/VirtualAccountProviderInterface.php` | Defined |
| `BachsPaymentProvider` | `app/Apis/Bachs/BachsPaymentProvider.php` | Throws `PaymentProviderNotConfiguredException` until implemented from official documentation |
| `BachsVirtualAccountProvider` | `app/Apis/Bachs/BachsVirtualAccountProvider.php` | Same; implement only if BACHs supports dedicated accounts |
| Provider configuration | `config/payments.php`, `app/Configs/PaymentConfiguration.php` | Defined; reads `BACHS_*` variables |
| Payments service | `app/Services/Payments/` | Structure and responsibilities documented |

Provider-specific code (HTTP calls, payload mapping, signature verification) stays in `app/Apis/Bachs/`. Kobbi's financial rules (what a verified payment means for orders, escrow, and the ledger) stay in `app/Services/`. They never depend on BACHs classes directly.

## Rules

1. **Initialization changes no balances.** `initializeOrderPayment` creates a `payment_transactions` row with status `initialized` and returns provider instructions.
2. **The client is not proof.** Redirect callbacks and "payment successful" client screens only trigger a status refresh. They never mark a payment as paid.
3. **Webhooks are verified.** Every webhook is verified with BACHs' documented signature method and the configured webhook secret before it is stored for processing. Invalid signatures get `401` and a security audit entry.
4. **Payments are verified with the provider.** Before posting to the ledger, Kobbi calls the provider's transaction verification and checks the amount, currency, reference, and store mapping.
5. **Idempotency.** `payment_webhook_events (provider, provider_event_id)` is unique. Processing takes a Redis lock on the payment reference, then checks the transaction status inside a database transaction. A duplicate event is a no-op.
6. **Reconciliation.** A mismatch (amount, currency, unknown account) never posts to the ledger. It creates a `reconciliation_records` row with status `mismatch` and alerts administrators.
7. **Failures.** Failed or expired payments release stock reservations and set the order status to `cancelled` (or keep it as `awaiting_payment` while a retry window is open).
8. **Refunds.** Refunds go through `PaymentProviderInterface::refundPayment` and are posted to the ledger only after the provider confirms them.
9. **Audit.** Every payment state change writes `audit_logs`. Credentials, card data, and full account numbers are never logged.
10. **No card storage.** Kobbi never stores card details. Card collection happens on the provider side.

## Virtual accounts

Every store is designed to have a dedicated virtual account relationship (`virtual_accounts` and `virtual_account_assignments`). Before relying on this:

- Confirm that BACHs offers dedicated or virtual accounts, the per-merchant limits, and how incoming transfers are reported (webhook fields, account reference).
- If dedicated accounts per store are not available, the fallback is a per-transaction reference on a pooled collection account, mapped to the store through `payment_transactions.kobbi_reference`. The same interface supports both.
- An account number alone never identifies a valid payment. The provider's verified transaction data must map to an active assignment for the store.
- The full account number is visible only to store members with `finance.manage`. Other members see a masked number.

## Integration gaps to confirm with BACHs

| Capability | Needed for | Status |
| --- | --- | --- |
| Payment initialization API | Checkout payments | Unconfirmed |
| Transaction verification API | Verifying webhooks | Unconfirmed |
| Webhook signature method and secret | Webhook security | Unconfirmed |
| Dedicated virtual accounts per merchant or sub-merchant | Store virtual accounts | Unconfirmed |
| Payout or transfer API | Withdrawals | Unconfirmed |
| Refund API (full and partial) | Refunds and disputes | Unconfirmed |
| Sandbox environment | Automated testing | Unconfirmed |

When any capability is missing, record it here and add an alternative adapter behind the same interface. Do not fake it.
