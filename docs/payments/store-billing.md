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

Recurring store subscriptions are not implemented. BACHs currently supports recurring checkout with USD cards through configured recurring products. Do not advertise recurring billing until subscription lifecycle and renewal reconciliation are implemented and tested.
