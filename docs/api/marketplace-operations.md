# Marketplace API operations

All paths use `/api/v1`. Protected routes require a Sanctum session or bearer token and share a five-request-per-minute budget per user. Configure a shared Laravel cache across instances. The [route inventory](registered-routes.md) lists registered methods and controllers.

## Endpoint reference

Controller, validation, service and response references are split across [1](endpoint-reference-1.md), [2](endpoint-reference-2.md), [3](endpoint-reference-3.md) and [4](endpoint-reference-4.md). Follow the service dependency to its repository for the exact permission and persistence checks.

## Catalogue and discovery

`GET /search/results` accepts `q`, optional `store`, `category`, `brand`, `currency`, `minPriceMinor`, `maxPriceMinor`, `inStock`, `sort`, `page` and `perPage`. Price ranges and price sorting require a currency. Sorting accepts `newest`, `featured`, `priceAscending` and `priceDescending`.

`GET /products/compare` accepts repeated `productIds[]` UUIDs. It returns public product summaries, attributes and variant prices and availability. Unavailable products fail the request.

`GET /products/{productId}/questions` lists approved questions. Buyers submit `question` with POST. Platform moderators use `GET /administration/product-questions` and POST to `/administration/product-questions/{questionId}/moderation` with `status` and `reason`. Store staff with `products.manage` answer through `POST /products/{productId}/questions/{questionId}/answers`.

`GET /products/{productId}/reviews` returns paginated reviews and a count and average. POST accepts `rating` from 1 to 5 and `body`. A buyer needs a receipt-confirmed purchase and may review each product once. PATCH `/products/{productId}/reviews/{reviewId}` edits the buyer's own review.

Organic discovery and opt-in personalization remain separate from advertising. Organic product summaries carry `isSponsored: false`. GET and POST `/stores/{storeId}/advertising/campaigns`, GET and PATCH the campaign detail path, and POST its `/pause` path require `advertising.manage`. Campaign input contains `productId`, `name`, `budgetMinor` and `currency`. Edits return the campaign to review. Platform actors with `advertising.review` use GET `/administration/advertising/campaigns` and POST the campaign's `/moderation` path with `status` and `reason`. Approval does not fund or serve a campaign. Funding, event intake and sponsored placement are available behind configuration gates. See [advertising and real-time conversations](advertising-and-realtime.md).

## Store management

- GET and PATCH `/stores/{storeId}/settings` require `settings.manage`.
- GET and POST `/stores/{storeId}/roles` and PATCH and DELETE `/stores/{storeId}/roles/{roleId}` require `roles.manage`. Actors can delegate only permissions they hold.
- GET `/stores/{storeId}/members` and POST `/stores/{storeId}/members/invitations` require `members.manage`. Invitations accept `email` and `roleId` and return a single-use token.
- POST `/stores/{storeId}/members/invitations/accept` accepts `token` from the verified recipient. PATCH or DELETE `/stores/{storeId}/members/{memberId}` changes a role or deactivates membership.
- Product, collection and inventory operations require their corresponding store permissions. GET `/stores/{storeId}/inventory/movements` returns append-only stock history.
- GET `/stores/{storeId}/can-sell` reports readiness. Selling requires provider readiness and explicit financial-workflow verification.

## Carts and checkout

GET `/carts` lists owned carts. GET `/carts/{storeId}` reads one. POST `/carts/{storeId}/items` accepts `variantId` and `quantity`. PATCH or DELETE `/carts/{storeId}/items/{itemId}` changes or removes an item. DELETE `/carts/{storeId}` removes the cart. Cart quantities do not reserve stock.

Store staff with `shipping.manage` manage shipping options through GET and POST `/stores/{storeId}/shipping-options` and PATCH `/stores/{storeId}/shipping-options/{optionId}`. Buyers read available options with GET `/carts/{storeId}/delivery-options`.

POST `/checkout` requires an `Idempotency-Key` header and `cartId`, `addressId` and `deliveryOptionId`. The backend snapshots prices and the address, reserves stock and creates one store order. A repeated key with the same selection returns the same order. Conflicting reuse returns 409. GET `/orders` and `/orders/{orderId}` show owned orders. POST `/orders/{orderId}/cancellation` cancels an unpaid order before payment initialization. Store order reads require `orders.view` and use `/stores/{storeId}/orders` and its order detail path.

## Payments and fulfilment

POST `/payments` accepts `orderId` and requires an `Idempotency-Key`. GET `/payments/{paymentId}` is an owned read and never changes payment state. Only a verified provider event can mark an order paid. POST `/webhooks/payments/bachs` accepts raw signed BACHs payloads without a user session and has a separate rate limit. A scheduled processor verifies the provider transaction and posts the ledger.

GET and POST `/stores/{storeId}/deliveries` provide permission-scoped delivery operations. POST accepts `orderId`, `action` as `dispatch` or `deliver`, and optional `trackingReference`. GET `/orders/{orderId}/tracking` is available to the buyer. POST `/orders/{orderId}/receipt-confirmation` records buyer receipt. Escrow release also requires delivery, settled fees, the hold period and no open dispute.

GET and POST `/orders/{orderId}/disputes` list or open buyer disputes. POST accepts `reason`. POST `/orders/{orderId}/disputes/{disputeId}/evidence` accepts a private uploaded `mediaFileId`. Platform reviewers use GET `/administration/disputes`, GET its detail path and POST its `/resolution` path. Resolution supports seller and full buyer-refund outcomes and requires password and configured authenticator verification.

## Financial reads

GET `/stores/{storeId}/wallet` and `/stores/{storeId}/wallet/transactions` require `finance.view`. GET `/stores/{storeId}/virtual-accounts` returns masked details. The `details=1` option requires `finance.manage`. POST requires `finance.manage`, an active provider capability and the separate virtual-account configuration gate.

Withdrawal requests, refund reconciliation and settlement statements are described in [financial workflows](financial-workflows.md). Execution is gated and live provider acceptance remains unverified.

## Conversations and administration

Buyer and store conversation directories and messages enforce current access. Sends accept `body` and `clientMessageId`. Read cursors advance monotonically. Reporting, blocking and support operations are listed in the route inventory.

GET `/notifications` and PATCH `/notifications/{notificationId}` operate on the caller's inbox. GET `/users/me/activity` lists retained private activity.

Optional inbox email is queued only when `INBOX_EMAIL_DELIVERY_ENABLED` is enabled. The worker checks the current email preference and verified address before sending. Configure a durable queue and mail transport. Security mail uses its separate transactional flow. Real-time conversation delivery requires Reverb configuration. See the [real-time guide](advertising-and-realtime.md).

Platform dashboard metrics depend on current permissions. User and store restrictions require a reason and strong authentication. Moderation, audit, ledger and reconciliation reads require their respective platform permissions. Reconciliation lists pending and review webhook events. The finance-only escrow-balances endpoint lists periodic provider coverage snapshots. Finance readers can inspect withdrawals and settlements. Superadmins can create administrators and grant platform permissions.
