# BACHs Connect review

## Selected setup

The [escrow use case](https://docs.bachs.io/build/use-cases/escrow) places charges in the platform balance. Kobbi uses platform-owned charges, transfers after receipt confirmation and seller-requested payouts. The platform is responsible for charge disputes, refunds and processing costs. The seller is entitled to the full order proceeds for new orders.

The [marketplace guide](https://docs.bachs.io/connect/guides/marketplace) describes automatic transfers at settlement. Kobbi does not use destination charges or direct charges for new escrow payments. Historical direct charges remain supported for reconciliation.

## Controls

| Area | Behavior |
| --- | --- |
| Onboarding | Payout-only connected accounts, hosted payout destination links and live capability checks |
| Payout schedules | Manual platform and seller schedules required for selling |
| Release | Delivery, buyer confirmation, fee settlement, elapsed hold and no open dispute or restriction |
| Transfer | Platform to seller, persisted reference, verified provider status before unlock |
| Refund | Platform charge refunded before release; full refunds only |
| Withdrawal | Seller permission, idempotency key, ledger reservation and verified payout |
| Provider disputes | Signed events block release until the provider confirms a win. Dispute evidence submission and loss accounting remain incomplete |

Dispute events with a usable identifier are reconciled through the provider dispute endpoint. Unlinked events and non-won disputes continue to block release for operator review. Historical events without identifiers remain held.

Provider settlement can lag payment success. Only available funds can transfer. A transfer that has an uncertain outcome remains pending reconciliation. Do not issue a second transfer with a new reference.

## Provider references

Read [Connect setup](https://docs.bachs.io/connect/choose-your-integration), [accounts](https://docs.bachs.io/connect/accounts), [capabilities](https://docs.bachs.io/connect/capabilities), [requirements](https://docs.bachs.io/connect/requirements), [onboarding](https://docs.bachs.io/connect/onboarding), [responsibilities](https://docs.bachs.io/connect/responsibilities), [balances](https://docs.bachs.io/connect/balances), [fees](https://docs.bachs.io/connect/fees), [transfers](https://docs.bachs.io/connect/transfers), [payouts](https://docs.bachs.io/connect/payouts) and [refunds](https://docs.bachs.io/connect/refunds-and-disputes).

Review [migration changes](https://docs.bachs.io/connect/migrate/changes) and [migration steps](https://docs.bachs.io/connect/migrate/steps) before changing deployed accounts. Account closure requires resolving outstanding balances and obligations. See [removal](https://docs.bachs.io/connect/guides/remove-an-account), [fields](https://docs.bachs.io/connect/reference/fields), [money](https://docs.bachs.io/connect/reference/money) and [errors](https://docs.bachs.io/connect/reference/errors).

## Go-live checks

Confirm business approval, manual platform payouts, API scopes, webhook event subscriptions, destination verification, available reserves and deployment secrets. Exercise paid and refunded orders, duplicate events, delayed settlement, disputes, transfer retries and failed payouts in the [sandbox](https://docs.bachs.io/connect/testing). Follow [go-live guidance](https://docs.bachs.io/connect/go-live). No live transaction has been verified by these automated tests.
