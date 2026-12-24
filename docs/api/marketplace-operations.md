# Marketplace API operations

All paths use the `/api/v1` prefix. Protected routes require a Sanctum session or bearer token and share the five-request-per-minute user budget. Use a shared Laravel cache across instances. The [route inventory](registered-routes.md) lists every registered endpoint.

## Search and comparison

`GET /search/results` accepts `q`, optional `store`, `category`, `brand`, `currency`, `minPriceMinor`, `maxPriceMinor`, `inStock`, `sort`, `page` and `perPage`. Price ranges and price sorting require a currency. Sorting accepts `newest`, `featured`, `priceAscending` and `priceDescending`. Featured currently uses publication order. Results are paginated and include only publicly eligible products.

`GET /products/compare` accepts repeated `productIds[]` UUIDs within the configured comparison limit. It returns public product summaries, active attributes and variant prices and availability. The request fails if any product is unavailable.

`GET /products/{productId}/questions` lists public questions and answers. Authenticated buyers submit `question` using `POST /products/{productId}/questions`. Staff with `products.manage` answer through `POST /stores/{storeId}/products/{productId}/questions/{questionId}/answer` with `answer`. Verified-purchase reviews await the order workflow.

## Store management

- `GET, PATCH /stores/{storeId}/settings` requires `settings.manage`. Patch accepts name, description, support_email and timezone.
- `GET, POST /stores/{storeId}/roles` and `PATCH /stores/{storeId}/roles/{roleId}` require `roles.manage`. Create and update accept `name` and a `permissions` array. Actors can delegate only permissions they hold.
- `GET /stores/{storeId}/members` lists active members. `POST /stores/{storeId}/members/invitations` accepts `email` and `roleId`. Both require `members.manage`. The response contains a single-use invitation token valid for 48 hours. The inviter must deliver the token securely.
- `POST /store-invitations/accept` accepts `token` from the authenticated, email-verified recipient. `PATCH, DELETE /stores/{storeId}/members/{memberId}` changes the role using `roleId` or deactivates the member. The owner cannot be changed through these routes.
- Product, collection and inventory operations require `products.manage`, `collections.manage` and `inventory.manage` respectively. Access is scoped to active membership in the requested store.
- `GET /stores/{storeId}/inventory/movements` returns cursor-paginated, append-only stock history. `GET /stores/{storeId}/can-sell` is owner-only and reports readiness. `canSell` remains false until financial workflows are available.

## Buyer carts

`GET /carts` lists the caller's persistent carts. `GET /carts/{storeId}` reads one. `POST /carts/{storeId}/items` accepts `variantId` and `quantity` and sets that variant's quantity. `DELETE /carts/{storeId}/items/{itemId}` removes it. Prices and availability come from the server. Cart quantities do not reserve stock. The public `POST /carts` remains a separate quote endpoint.

## Conversations and notifications

A buyer starts or reopens a conversation through `POST /stores/{storeSlug}/conversations`. Participants use `GET, POST /conversations/{conversationId}/messages`, with `body` on submission. Store participants require `messages.manage`. `PUT /conversations/{conversationId}/read/{messageId}` advances the caller's read cursor without moving it backwards.

Message sends create inbox notifications for the other buyer or store owner. `GET /notifications` lists the caller's inbox and `PATCH /notifications/{notificationId}` marks an owned notification read. Real-time delivery, reporting, support assignment and external notifications remain unimplemented.

## Financial boundaries

Checkout, orders, payment ingress, ledger posting, escrow release and withdrawals remain unavailable over HTTP. Provider adapters and inventory reservation primitives are not a production commerce workflow. Do not enable selling until these workflows, idempotency and reconciliation are verified.
