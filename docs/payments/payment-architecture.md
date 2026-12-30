# Payment architecture

Kobbi uses [BACHs Connect escrow](https://docs.bachs.io/build/use-cases/escrow). The buyer pays the platform. BACHs holds the funds in the platform balance until Kobbi authorizes a transfer to the seller's connected account. Sellers request their own payouts through Kobbi. No marketplace payment commission is charged.

This model places charge, refund, dispute and processing-fee liability on the platform. BACHs holds the balance operationally, but Kobbi controls release decisions and must maintain sufficient available funds. It does not establish a regulated escrow arrangement. Obtain provider and legal approval before production use.

## Account setup

New seller accounts request payouts, use hosted payout-destination onboarding, and have no dashboard. Responsibilities for fees and losses are assigned to the platform. Kobbi verifies active payouts and platform transfers, disabled dashboard money controls and manual payout schedules. The platform's own automatic payouts must also be disabled in BACHs. A store cannot sell until verification and the other selling gates pass.

## Collection and release

1. Create a checkout for one store on the platform without `X-Account-Id`, `transfer_data` or `platform_fee`.
2. Verify the signed webhook and fetch the payment in platform context. Match the checkout, reference, currency and amount before posting the ledger and consuming stock.
3. Record the settled processing fee as a platform expense. Keep the full seller proceeds locked. The platform must fund any processing-fee shortfall.
4. After delivery and buyer confirmation, check holds, disputes and restrictions. Transfer the seller's share to the connected account with a durable reference and idempotency key.
5. Verify the transfer source, destination, amount and paid status before making the ledger balance withdrawable.
6. Only a seller-authorized withdrawal request can initiate a payout. Reserve the requested amount and reconcile the provider payout before completing the withdrawal. Payout fees are platform expenses.

Historical direct charges retain their original account context and commission snapshots. Do not rewrite historical financial records.

## Provider boundaries

| Operation | BACHs API |
| --- | --- |
| Platform checkout | `POST /v1/checkout-sessions` without account header |
| Verify payment | `GET /v1/payments/{charge_id}` in platform context |
| Release | `POST /v1/transfers` to the connected account |
| Refund before release | `POST /v1/refunds` in platform context |
| Seller payout | `POST /v1/payouts` with seller `X-Account-Id` |
| Payout schedule | `GET /v1/balance_settings` for platform and seller |

Provider calls use persisted idempotency references. A redirect never proves payment. Signed events are stored before processing. Uncertain transfers remain submitted until verified; they cannot unlock funds on a timeout.

## Production requirements

Use [BACHs testing](https://docs.bachs.io/connect/testing) and [go-live guidance](https://docs.bachs.io/connect/go-live). Verify account capabilities, manual schedules, webhook subscriptions, key scopes and balance availability in the actual environment. Keep the platform balance above total outstanding held obligations in each currency, including reserves for fees and refunds. There is no platform payout endpoint in Kobbi. External dashboard withdrawals can still deplete the balance and require operational controls. Automated provider dispute resolution remains outstanding. The scheduled balance check records available, pending and reserve balances against outstanding platform escrow every five minutes. Selling requires a funded snapshot less than ten minutes old. A shortfall, negative balance in any supported currency, or unavailable provider blocks selling. Snapshots are periodic observations and cannot prevent external withdrawals between checks. Run `php artisan escrow:reconcile-balances` to initialize or refresh them.

Store opening fees, recurring store subscriptions and advertising are separate platform revenue workflows. Marketplace checkout does not deduct a commission for them. See [store billing](store-billing.md) and [advertising](../api/advertising-and-realtime.md) for configuration, verification and funding boundaries.

See [escrow and settlement](escrow-and-settlement.md), [wallet and ledger](wallet-and-ledger.md) and the [Connect review](bachs-connect-review.md).
