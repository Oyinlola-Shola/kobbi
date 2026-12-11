# Withdrawals service

## Responsibility

Seller withdrawals from the **withdrawable** balance only, with idempotent processing, provider payout, and reconciliation. Locked funds can never be withdrawn.

## Data ownership

`withdrawal_requests`

## Commands

- `requestStoreWithdrawal` (Idempotency-Key)
- `processWithdrawalPayout` (queued)
- `completeWithdrawal`
- `reverseFailedWithdrawal`
- `rejectWithdrawal`

## Queries

- `getStoreWithdrawals`
- `getWithdrawal`

## Dependencies

Wallets, RiskManagement (limits), FraudPrevention, `PayoutProviderInterface` (`BachsPayoutProvider`: `POST /v1/payouts` as the store's connected account to its approved payout destination).

## Events

- `WithdrawalRequested`
- `WithdrawalCompleted`
- `WithdrawalReversed`

## Authorization boundaries

Requires `finance.withdraw` in the store and a verified payout account. Validates the amount against the withdrawable balance under a row lock.
