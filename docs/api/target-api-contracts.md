# Target API contracts

These tables describe the intended product surface. Some operations now exist
under different paths or with narrower behavior. Use the
[implementation inventory](backend-api-inventory.md) and
[registered routes](registered-routes.md) to determine availability. A target
contract is not a deployed API guarantee.

## Buyer dashboard and purchase APIs

These tables retain product targets alongside implemented operations. Use the registered route inventory and completion audit for actual paths and availability. Persistent carts use GET /carts and store IDs. Payment initialization uses POST /payments with orderId and an idempotency key. Refunds are authorized through administration dispute resolution.

| Method | Path | Minimum behavior |
| --- | --- | --- |
| GET | `/users/me/dashboard` | Server-shaped overview, sections and allowed actions |
| GET, POST | `/users/me/wishlist` | List/save products |
| DELETE | `/users/me/wishlist/{productId}` | Remove a saved product |
| GET | `/users/me/carts` | Persistent carts grouped by store |
| POST | `/carts/{storeId}/items` | Add a product variant to that store's cart |
| PATCH, DELETE | `/carts/{cartId}/items/{itemId}` | Quantity update/removal |
| GET | `/carts/{cartId}/delivery-options` | Eligible delivery quotes |
| POST | `/checkout` | Create one single-store order with server prices |
| GET | `/orders`, `/orders/{orderId}` | Own paginated orders and detail |
| POST | `/orders/{orderId}/cancellation` | Cancel only when server policy permits |
| POST | `/orders/{orderId}/payments` | Initialize payment; never update balances |
| GET | `/payments/{paymentId}` | Read recorded verified payment status |
| GET | `/orders/{orderId}/tracking` | Delivery events |
| POST | `/orders/{orderId}/receipt-confirmation` | Buyer receipt; may trigger escrow release |
| GET, POST | `/orders/{orderId}/disputes` | Own disputes and evidence submission |
| GET | `/orders/{orderId}/refunds` | Refund state |
| POST | `/products/{productId}/reviews` | Verified-purchase review |
| GET | `/notifications` | Paginated notifications |
| PATCH | `/notifications/{notificationId}` | Mark own notification read |

## Store dashboard APIs

Use store UUIDs for private resource routes. Public storefront routes use slugs.
The registered route inventory specifies the currently available paths.

| Method | Path | Required boundary |
| --- | --- | --- |
| GET | `/users/me/stores` | Own active memberships and server-returned permissions |
| POST | `/stores` | Create store and owner membership in one transaction |
| GET | `/seller/stores/{storeSlug}/dashboard` | Authorized overview and allowed sections |
| GET, PATCH | `/stores/{storeId}/settings` | Settings permissions |
| GET, POST | `/stores/{storeId}/verification` | Owner/authorized verification workflow |
| GET, POST | `/stores/{storeId}/verification/evidence` | Owner reads status or submits completed private media |
| DELETE | `/stores/{storeId}/verification/evidence/{mediaFileId}` | Owner removes unsubmitted or rejected private evidence; pending and approved evidence is retained |
| GET, POST | `/stores/{storeId}/products` | Catalogue permissions |
| GET, PATCH, DELETE | `/stores/{storeId}/products/{productId}` | Scoped product lifecycle; do not erase historical order data |
| POST | `/stores/{storeId}/products/{productId}/publication` | Authorized publish/unpublish |
| GET, POST | `/stores/{storeId}/products/{productId}/variants` | Scoped variants |
| PATCH, DELETE | `/stores/{storeId}/products/{productId}/variants/{variantId}` | Scoped variant lifecycle |
| GET, POST | `/stores/{storeId}/collections` | Scoped collections |
| PATCH, DELETE | `/stores/{storeId}/collections/{collectionId}` | Collection maintenance |
| GET | `/stores/{storeId}/inventory` | Exact private stock, pagination |
| POST | `/stores/{storeId}/variants/{variantId}/inventory/adjustments` | Stock change with reason and append-only movement |
| GET | `/stores/{storeId}/stock-movements` | Read-only movement history |
| GET | `/stores/{storeId}/orders`, `/stores/{storeId}/orders/{orderId}` | Store-owned orders |
| POST | `/stores/{storeId}/orders/{orderId}/fulfilment` | Validated state transition |
| GET, POST | `/stores/{storeId}/deliveries` | Shipping/fulfilment workflow |
| GET, PUT | `/stores/{storeId}/shipping-options` | Authorized delivery configuration |
| GET | `/stores/{storeId}/wallet` | Ledger-derived locked/withdrawable balances |
| GET | `/stores/{storeId}/wallet/transactions` | Read-only ledger-backed history |
| GET, POST | `/stores/{storeId}/withdrawals` | Finance permission; unlocked funds only |
| GET | `/stores/{storeId}/settlements` | Settlement history |
| GET | `/stores/{storeId}/virtual-accounts` | Mask account details according to permissions |
| POST | `/stores/{storeId}/orders/{orderId}/refunds` | Authorized refund command and idempotency |
| GET, POST | `/stores/{storeId}/members` | Members management |
| PATCH, DELETE | `/stores/{storeId}/members/{memberId}` | Role/status change and removal |
| GET | `/stores/{storeId}/roles` | Assignable roles and permissions |

Target behavior is subject to the registered implementation and its permission checks.
All other store operations use the established store permission conventions.

## Platform administration APIs

Admin permissions are separate from store memberships. Verification review,
permission grants and taxonomy writes are registered. The registered route inventory identifies available operations. Settings and alternative dashboard paths remain targets where unregistered.

| Method | Path | Minimum behavior |
| --- | --- | --- |
| GET | `/administration/dashboard` | Authorized queues, exceptions and allowed sections |
| GET | `/administration/users`, `/administration/users/{userId}` | Paginated/searchable account inspection |
| POST | `/administration/users/{userId}/restrictions` | Audited restriction with reason |
| GET | `/administration/stores`, `/administration/stores/{storeId}` | Store inspection |
| POST | `/administration/stores/{storeId}/restrictions` | Audited suspension/restriction |
| GET | `/administration/verifications` | Verification review queue |
| POST | `/administration/verifications/{verificationId}/decision` | Reasoned approve/reject |
| POST | `/administration/administrators/{administratorId}/permissions` | Superadmin grants an allowlisted permission with an audit reason |
| POST | `/administration/catalogue/taxonomy` | `catalogue.manage` creates an audited category, brand or product attribute |
| PATCH | `/administration/catalogue/taxonomy/{type}/{taxonomyId}` | `catalogue.manage` renames or deactivates a definition without removing historical product references |
| GET | `/administration/moderation/reports` | Moderation queue |
| POST | `/administration/moderation/reports/{reportId}/decision` | Authorized, audited outcome |
| GET | `/administration/disputes`, `/administration/disputes/{disputeId}` | Evidence and history |
| POST | `/administration/disputes/{disputeId}/resolution` | Domain command; no direct balance editing |
| GET | `/administration/reconciliation` | Payment/ledger reconciliation exceptions |
| GET | `/administration/withdrawals`, `/administration/settlements` | Finance review queues |
| GET | `/administration/ledger/transactions` | Read-only auditable ledger |
| GET | `/administration/audit-logs` | Filtered append-only audit history |
| GET, PATCH | `/administration/settings` | Allowlisted non-secret settings, audit on change |
| GET | `/administration/access` | Current platform role, capabilities and grantable permissions |
| GET, POST | `/administration/administrators` | Superadmin-only list and normal-admin creation/invitation |

Normal administrators never receive administrator-management rights. Verification reviewers receive private signed access only to evidence linked to a submission.
Role and sender identity come from authentication, not a client role selector.

## Activity, support and real-time messaging APIs

| Method | Path | Minimum behavior |
| --- | --- | --- |
| GET | `/users/me/activity` | Own meaningful actions, cursor pagination, no secrets |
| GET, POST | `/conversations` | Accessible buyer-store and platform-support conversations |
| GET | `/conversations/{conversationId}/messages` | Named immutable senders, sequence cursor |
| POST | `/conversations/{conversationId}/messages` | Auth-derived sender, client send identifier, persist before publish |
| PUT | `/conversations/{conversationId}/read-cursor` | Monotonic participant read cursor |
| POST | `/conversations/{conversationId}/reports` | Authorized report/block workflow |
| GET | `/administration/support` | Permission-scoped support queue |
| PUT | `/administration/support/{conversationId}/assignment` | Staff assignment, preserve prior reply authors |
| POST | `/administration/support/{conversationId}/escalation` | Audited escalation to superadmin |
| PUT | `/administration/support/{conversationId}/status` | Audited open/resolved/closed transition |
| POST | `/administration/support/{conversationId}/notes` | Staff-only internal notes |

Private broadcasting authorization is mounted at `POST /api/v1/broadcasting/auth`.
Use authenticated private channels and reconnect replay, not public room names.
See [Communication architecture](../architecture/communication-architecture.md)
for membership checks, named authors, idempotency and audit requirements.

See [platform integrations, later APIs and guarantees](backend-api-integrations-and-guarantees.md) for the remaining integration and response guarantees.
