# Communication, administration and activity

## Current implementation versus production

The API can start or reopen a buyer-store conversation. Message send, history,
read cursors and support workflows are not registered.

Web and mobile share `CommunicationApi` and `AdministratorManagementApi` from
`packages/api-contracts`. The demo adapters live in `packages/mock-catalog`.
They provide named message histories, scoped conversations, send identifiers,
live in-process notifications, activity records and superadmin grant management.
They do not provide durable storage, authenticated cross-device messaging,
push notifications or a deployed WebSocket service.

Production implementations belong in the existing Laravel modular monolith:
Conversations, Messages, Notifications, Administration and AuditLogs.
Use their commands, queries and repository contracts. Do not introduce a
separate chat microservice or put permission decisions in the frontend.

## Platform roles

`superadmin` and `admin` are platform roles, separate from store membership.
Only a superadmin creates or invites normal administrators and grants
allowlisted permissions. Grantable permissions cover user/store inspection,
store verification review, catalogue taxonomy management, moderation, support
replies, disputes, finance reads and audit reads.
An ordinary administrator cannot grant permissions, promote themselves, create
another administrator or modify a superadmin, regardless of store ownership.

Production administration must use authenticated actor identity and
server-returned capabilities. Ignore any client-supplied acting role.
Secure initial superadmin provisioning through an explicit audited operational
process; never default a new account to superadmin. Protect the last active
superadmin from accidental removal. Require strong authentication and recent
confirmation for grants and restrictions.

Web mock workspaces use the authenticated seeded account, not a selectable
acting role. Buyer accounts cannot open store management or administration;
ordinary admins cannot become superadmins through a URL parameter. Mobile
account navigation exposes only workspaces eligible for its signed-in session.

## Conversation model

Store pages offer a message action on web and mobile. Signed-out visitors must
sign in; authenticated customers start or reopen a thread through
`POST /api/v1/stores/{storeSlug}/conversations`, returning `ConversationSummary`
in the standard data envelope. The request does not contain a sender or
participant list. This is a required backend endpoint, not an implemented
Laravel route. Web uses the session cookie and CSRF token; mobile uses its
authenticated HTTP adapter.

The backend resolves a public eligible store, verifies contact policy and
derives the customer and authorized store recipients. Enforce a unique
customer/store conversation key transactionally so retries and concurrent starts
return the same thread. Reject contacts to one's own store and rate-limit new
contacts. Starting a thread records a named activity event; sending the first
message remains a separate idempotent operation. The clients open the returned
thread directly, including new stores with no pre-existing conversation.

Use one conversation model with kinds `store_customer` and `platform_support`.
Participants carry User identity, membership state and read cursor.
Platform support accepts buyers and stores; the assigned administrator or
superadmin replies as an individual, not as an anonymous shared account.
Store-customer conversations are scoped to that store's authorized members and
the buyer. Platform staff need explicit authorized assignment or moderation
access, not automatic access to every store conversation.

Each persisted message includes an immutable sender User identifier, display
name/role snapshot, conversation identifier, monotonic sequence and timestamp.
Historical replies retain their author when an administrator's name, role or
assignment changes. Public sender metadata does not expose staff permissions.
The send request carries only conversation, body and client message identifier;
the backend derives the sender from authentication.

Membership is checked for every list, detail, send, attachment and subscription.
Return 404 for inaccessible conversations. A readable thread without reply
permission shows a read-only state. Audit administrative access separately.

## Real-time delivery

1. Authorize and validate the send command, including message length, rate
   limits, conversation lock and participant status.
2. Persist the message and its per-conversation sequence in a transaction.
   Uniqueness covers sender, conversation and client message identifier.
3. On a retry, return the same persisted message; reject reuse with a different
   body. Publish the event only after the transaction commits.
4. Broadcast to authenticated private channels using Laravel's broadcasting
   integration and a compatible transport such as Reverb. Authorize channels
   through membership and staff assignment, using the same policies as HTTP.
5. Reconnect by fetching messages after the last received sequence. Deduplicate
   events by message identifier and paginate by sequence, not timestamp/offset.
6. Maintain separate persisted, delivered and read states. Advance a read
   cursor monotonically; never mark a message read merely because it was sent.

Use ephemeral Redis TTLs for presence and throttled typing signals, not
per-keystroke database writes. Both clients remove subscriptions on navigation
or logout and display disconnected/retrying states. Offline retries retain the
same send identifier. Do not acknowledge a send before persistence.

## Support operations

Support queues need assignment, priority, state, escalation and internal notes.
Store-to-platform threads can escalate to a superadmin without erasing prior
replies. Internal notes are visible only to authorized platform staff.
Keep notes distinct from customer-visible messages. Audit who assigned,
escalated, replied, restricted access or resolved the case, with reason and time.
Moderation changes preserve an audit history; never silently replace authors.

Media uses authorized signed R2 uploads. Validate content type, size and access
before attaching media; do not expose public URLs for private support evidence.
Block/report controls and first-contact rate limits prevent unsolicited spam.

## User activity and audit

The user sees their own meaningful account and commerce actions: sign-in
events, profile/address changes, saved products, orders, payment status changes,
receipt confirmations, disputes and support interactions.
Optional discovery history must be documented and preference-controlled.
"Everything they do" does not include passwords, tokens, keystrokes, complete
private request bodies or payment-provider credentials.

The backend records actor, action, subject, timestamp, outcome and correlation
identifier. Financial events remain ledger-backed and immutable.
Activity queries scope to the requesting User; admin audit queries require
platform audit permissions. Store members do not gain platform audit access.
Define retention, access and redaction rules for nonfinancial activity and chat;
do not conflate user-facing history with unrestricted surveillance.

The demo records named chat sends and administrator creation/grants.
It does not automatically capture every existing frontend interaction.
Production audit must be emitted by domain commands after successful state
changes, with denied sensitive operations recorded without leaking private data.

## Acceptance tests before production

- Cross-user and cross-store message/history/channel access is denied.
- An ordinary admin cannot create accounts, grant permissions or self-promote.
- Every admin/store/buyer reply retains the correct named actor.
- Duplicate sends, reconnect replay and simultaneous sends preserve order.
- Assignment/removal/revocation takes effect on HTTP and live subscriptions.
- Internal notes and private attachments never reach buyers.
- Sends survive process restarts; delivery/read receipts are distinct.
- Audit events retain actor identity and do not contain sensitive secrets.
