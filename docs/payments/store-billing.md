# Store billing

Store opening fees are separate platform revenue. They do not change buyer escrow, seller proceeds or marketplace commissions.

## Opening payment

Set `STORE_OPENING_FEE_MINOR` to a positive NGN minor-unit amount to require payment before selling. For example, 100000 represents ₦1,000. The default is zero and does not require a fee. Existing stores must also pay if the fee is enabled. The configured amount is captured when the payment is first created.

| Method | Path | Access | Behavior |
| --- | --- | --- | --- |
| GET | `/api/v1/stores/{storeId}/opening-payment` | Authenticated store owner | Returns the payment or null |
| POST | `/api/v1/stores/{storeId}/opening-payment` | Authenticated store owner | Creates or returns the store's single checkout |

Both routes share the five-per-minute authenticated limit. No request body or client amount is accepted. The data envelope contains `id`, `status`, `amountMinor`, `currency`, `checkoutUrl` and `paidAt`. Cross-store access returns 404. An unconfigured fee or an initialization outside the provider idempotency window returns 409. Provider failures do not mark a payment paid.

Configure BACHs credentials and checkout redirect URLs. The scheduled `store-billing:reconcile-openings` command verifies the checkout and charge with BACHs, checks the reference and amount, and posts revenue and processing fees to the immutable ledger before marking the payment paid. Redirects do not grant selling eligibility. Uncertain initialization outside the idempotency window needs operator reconciliation. Verify live provider responses and settlement before enabling fees.

## Monthly store subscriptions

Configure a BACHs fixed-price monthly USD product without a trial. Set `BACHS_STORE_SUBSCRIPTION_PRODUCT` to its product ID and `STORE_SUBSCRIPTION_AMOUNT_MINOR` to its USD price in cents. BACHs currently supports recurring USD card payments. The server verifies the product, price and cadence before creating checkout.

Set `STORE_SUBSCRIPTION_REQUIRED=true` to require an active subscription for selling. The default is false. Past-due, unpaid, paused and canceled subscriptions block selling when this gate is enabled. An active subscription scheduled for cancellation remains eligible through the verified period end.

| Method | Path | Access | Behavior |
| --- | --- | --- | --- |
| GET | `/api/v1/stores/{storeId}/subscription` | Store owner | Returns the current subscription or null |
| POST | `/api/v1/stores/{storeId}/subscription` | Store owner | Creates or returns a hosted checkout |
| POST | `/api/v1/stores/{storeId}/subscription/portal` | Store owner, password and configured authenticator | Returns a short-lived BACHs billing portal URL |

The subscription response contains `id`, `status`, `amountMinor`, `currency`, `checkoutUrl`, `periodEnd` and `cancelAtPeriodEnd`. The portal response contains `url`. Portal URLs are credentials and must not be logged.

Subscribe the signed webhook endpoint to `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted` and `collection.succeeded`. Subscription events trigger a fresh provider read and validate the store, customer, price, currency and cadence. Successful verified charges post revenue and processing fees once to the ledger. A charge arriving before the subscription event or before fee settlement is retried by the webhook worker. Monitor reconciliation events in administration for unresolved failures.

Live BACHs sandbox checkout, renewal and portal verification remain required before enabling the selling gate. Verified expired checkouts allow a new attempt while preserving history.
