# BACHs Connect and escrow review

## Selected model

Kobbi uses direct charges with platform responsibility for negative balances. The buyer pays the store, the platform earns a `platform_fee`, and the store's payout schedule must be manual. Kobbi maintains locked and withdrawable balances in its own ledger. This follows [Platform, you manage risk](https://docs.bachs.io/connect/guides/platform-you-manage-risk) and the [setup matrix](https://docs.bachs.io/connect/reference/setups).

The [escrow use case](https://docs.bachs.io/build/use-cases/escrow) describes a different arrangement. The platform owns the charge, holds money in its own available balance, and transfers the seller's share after release. Kobbi does not implement that arrangement. Changing charge ownership would alter refund liability, onboarding, fee accounting and payout controls. It requires an explicit architecture decision and migration plan. Manual payout controls and a ledger are not proof of regulated escrow or permission to hold client money. Obtain legal and provider approval for the intended model.

## Money and controls

| Area | Kobbi behavior | Provider reference |
| --- | --- | --- |
| Account setup | Requests payment capabilities, platform losses and fees, Express dashboard with payout controls disabled. Account setup is fixed at creation. Verify actual returned settings. | [Accounts](https://docs.bachs.io/connect/accounts), [responsibilities](https://docs.bachs.io/connect/responsibilities), [dashboard](https://docs.bachs.io/connect/seller-dashboard) |
| Onboarding | Express permits hosted collection. The account's current requirements and active capabilities determine readiness. Redirects do not prove verification. | [Onboarding](https://docs.bachs.io/connect/onboarding), [requirements](https://docs.bachs.io/connect/requirements), [capabilities](https://docs.bachs.io/connect/capabilities) |
| Collection | Account-scoped checkout, verified charge identity and amount, commission and currency. No destination charge. | [Money movement](https://docs.bachs.io/connect/money-movement), [money fields](https://docs.bachs.io/connect/reference/money) |
| Settlement | Provider pending, reserve and available balances differ from Kobbi's internal holds. Only available funds can move. Provider settlement does not itself authorize release. | [Balances](https://docs.bachs.io/connect/balances) |
| Fees | Read the settled fee payer. Recover platform advances through account-to-platform transfers, verifying the transfer before unlocking net proceeds. | [Fees](https://docs.bachs.io/connect/fees), [transfers](https://docs.bachs.io/connect/transfers) |
| Release | Buyer receipt, delivery, fee settlement, elapsed hold and no open internal or recorded provider dispute are required. Seller delivery cannot release money. | [Escrow use case](https://docs.bachs.io/build/use-cases/escrow) |
| Withdrawals | Reserve only withdrawable ledger funds. Verify account controls, manual schedule and destination before payout; reconcile status and fees. | [Payouts](https://docs.bachs.io/connect/payouts) |
| Refunds | Refund the store's charge in store context. Platform commission is funded back to the store first. Processing fees are retained and charged to the store. | [Refunds and disputes](https://docs.bachs.io/connect/refunds-and-disputes) |
| Disputes | Signed provider dispute events are retained for review and block release and new refund submissions. A missing charge ID blocks the affected account. Won disputes require operator investigation before any release. Automated provider dispute resolution and accounting remain incomplete. | [Dispute event](https://docs.bachs.io/guides/webhooks/events/dispute-created), [refunds and disputes](https://docs.bachs.io/connect/refunds-and-disputes) |

Provider events may arrive late or out of order. The hold only covers events already received. Before live use, establish provider-side dispute polling and reconciliation, response-deadline handling, loss/negative-balance postings and a controlled resolution process. A provider dispute can debit a balance after release. The current internal ledger does not establish recovery of those losses.

## Migration and production

The [migration overview](https://docs.bachs.io/connect/migrate/overview) states the old API retirement date. Review [all changes](https://docs.bachs.io/connect/migrate/changes) and [migration steps](https://docs.bachs.io/connect/migrate/steps) against deployed account records. Verify capability names and dashboard switches, including transitional names in capability webhooks. Do not silently recreate connected accounts with outstanding obligations.

[Marketplace](https://docs.bachs.io/connect/guides/marketplace) uses platform-owned charges and transfers. [BACHs-managed risk](https://docs.bachs.io/connect/guides/platform-bachs-manages-risk) leaves losses with BACHs and restricts taking back money to prior transfers. Neither provides the current direct-charge platform control model.

Before enabling collection, follow [testing](https://docs.bachs.io/connect/testing) and [go live](https://docs.bachs.io/connect/go-live). Confirm registered business status, live key scopes, connected account controls, available balances, payout destinations and the platform's ability to cover fees and losses. Subscribe the webhook to Connect or all events. Exercise real provider sandbox settlement, refunds, disputes, transfer and payout failures and reconcile each ledger entry. Sandbox capabilities activate faster than live capabilities.

Account removal requires the [documented closure checks](https://docs.bachs.io/connect/guides/remove-an-account). Kobbi has no automated provider account closure flow. Resolve balances and obligations before closure and preserve financial history. See [account fields](https://docs.bachs.io/connect/reference/fields), [money fields](https://docs.bachs.io/connect/reference/money) and [error reference](https://docs.bachs.io/connect/reference/errors) for exact provider rules.

The [BACHs documentation MCP](https://mcp.bachs.io/docs) exposes read-only `search_docs` and `read_doc` tools over JSON-RPC. This review used its documentation and the linked official pages. No live credentials or transactions were used.
