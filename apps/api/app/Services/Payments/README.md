# Payments service

## Responsibility

Payment initialization, webhook intake, provider verification, and payment audit records. Only verified and reconciled provider transactions lead to ledger postings. See `docs/payments/payment-architecture.md`.

## Data ownership

`payment_providers`, `payment_transactions`, `payment_webhook_events`

## Commands

- `initializeOrderPayment`
- `recordPaymentWebhookEvent`
- `verifyProviderPaymentEvent` (queued, idempotent, locked)
- `markPaymentFailed`

## Queries

- `getPaymentStatus`
- `getOrderPayments`

## Dependencies

`PaymentProviderInterface` (`BachsPaymentProvider`: direct-charge checkout sessions on the store's BACHs Connect account with Kobbi's `platform_fee`, `GET /v1/payments/{charge_id}` verification as the store (status, processing fee, `fee_paid_by`), refunds as the store, and signed webhook parsing), Orders, Reconciliation, Wallets (ledger posting through Reconciliation).

## Events

- `PaymentVerified`
- `PaymentFailed`

## Authorization boundaries

Buyers can initialize and read payments only for their own orders. The webhook endpoint is unauthenticated but signature-verified. No endpoint marks a payment as paid from client input.
