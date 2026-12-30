# Advertising and real-time conversations

## Advertising

Paths are relative to `/api/v1`. Campaign list, creation, detail, edits and pause use `/stores/{storeId}/advertising/campaigns` and its `/{campaignId}` and `/{campaignId}/pause` paths. They require current store membership with `advertising.manage`. Creation and editing accept `productId`, `name`, `budgetMinor` and `currency`. Edits return the campaign to review. Platform reviewers with `advertising.review` use GET `/administration/advertising/campaigns` and POST `/administration/advertising/campaigns/{campaignId}/moderation` with `status` and `reason`.

POST `/stores/{storeId}/advertising/campaigns/{campaignId}/fund` requires advertising and finance management permissions, `amountMinor` and an `Idempotency-Key`. Funding transfers withdrawable funds to prepaid advertising. Only approved, funded and eligible products can appear in the separate sponsored rail. Organic items remain `isSponsored: false`. Sponsored items carry `isSponsored: true` and an encrypted serving token.

POST `/advertising/events` accepts `token` and `type` as `impression` or `click`. It is public and IP rate limited. Tokens bind the campaign, serving instance, expiry and price. A click requires an accepted impression. Replays do not bill twice. Each accepted event posts an immutable debit from prepaid funds to platform advertising revenue. Pausing returns unspent wallet-funded campaigns to the store. Campaigns with external funding retain unspent prepaid funds and can be resumed without converting external payments into withdrawable balances. Funded or spent campaigns cannot be edited.

Serving and spending default off. Configure `ADVERTISING_ENABLED`, `ADVERTISING_MAXIMUM_BUDGET_MINOR`, `ADVERTISING_IMPRESSION_PRICE_MINOR` and `ADVERTISING_CLICK_PRICE_MINOR` with approved positive limits. Personalization remains opt-in. A serving token is not proof of a human view, so monitor abuse before enabling billing.

## Conversations

The buyer and store conversation directories, message history, sends, read cursors, reports and blocking are listed in the [route inventory](registered-routes.md). Sends use `body` and `clientMessageId`. Retries return the existing message. Cursor history permits reconnect and replay. Read cursors only advance. Every operation checks current participation or store membership. Support assignment, escalation, status and internal notes require platform permissions. Internal notes are not broadcast to participants.

POST `/broadcasting/auth` accepts `socket_id` and `channel_name` for a private `conversations.{conversationId}` channel. Authorization checks current conversation access. Message events are dispatched after commit and contain only conversation ID, message ID and sequence. Clients fetch content through the authorized API. A previously subscribed socket may receive identifiers after membership revocation until disconnected, but cannot fetch message contents.

Configure `BROADCAST_CONNECTION=reverb`, Reverb app credentials, host, scheme, port and explicit allowed origins. Run the Reverb server and a durable queue worker behind TLS. The default disabled connection uses the null broadcaster. Verify private subscriptions, reconnect, revocation and queue operation in the deployment environment.

## Message delivery acknowledgements

Participants can acknowledge receipt with `PUT /conversations/{conversationId}/delivery-cursor` and a `messageId`. The cursor advances monotonically. A read acknowledgement also advances delivery. Message history reports `sent`, `delivered` or `read` based on the other side’s acknowledgements. For store messages, the buyer acknowledges receipt. For buyer messages, an authorized store member acknowledges receipt. A socket broadcast alone does not establish delivery. Persisted message content and sender snapshots are protected from updates and deletion by the database.

## External campaign funding

POST `/stores/{storeId}/advertising/campaigns/{campaignId}/checkout` accepts `amountMinor` and requires an `Idempotency-Key` header. The caller needs `advertising.manage` and `finance.manage` for the store. The campaign must be approved and eligible. Currency is taken from the campaign. The response contains `id`, `status`, `amountMinor`, `currency` and `checkoutUrl`.

Pending checkouts reserve the remaining campaign budget. Wallet funding respects that reservation. Editing and pausing are blocked while a checkout is pending. The scheduled `advertising:reconcile-checkouts` command verifies payment and processing fees before posting prepaid funds and recording campaign funding. Verified expired sessions release the reservation. Uncertain initializations outside the provider idempotency window require operator reconciliation.

POST `/stores/{storeId}/advertising/campaigns/{campaignId}/resume` requires `advertising.manage`. A paused campaign with external funding can resume when its product is still eligible. External prepaid funds remain restricted to advertising and cannot be withdrawn through the seller wallet. Refunds of unused external funding require a separate provider refund process.

## Delivery acknowledgements

PUT `/conversations/{conversationId}/delivery-cursor` requires an authenticated current conversation participant. Supply a UUID `messageId` belonging to that conversation. The response is `data.messageId` for the persisted cursor. Acknowledging an older message does not move the cursor backwards. Delivery acknowledgement is separate from reading and does not mark a message read. An inaccessible conversation or message returns 404. Invalid input returns 422.
