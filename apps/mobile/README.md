# Kobbi mobile

The React Native 0.89.0 (TypeScript) application for Kobbi buyers and sellers.

```bash
pnpm --filter @kobbi/mobile start
pnpm --filter @kobbi/mobile android
cd ios && bundle install && bundle exec pod install && cd .. && pnpm --filter @kobbi/mobile ios
```

Rules: [`AGENTS.md`](AGENTS.md). Architecture: [`../../docs/architecture/mobile-architecture.md`](../../docs/architecture/mobile-architecture.md).

## Demo workspaces

Use the normal Sign in form with `buyer@demo.kobbi.test`,
`owner@demo.kobbi.test`, `admin@demo.kobbi.test` or
`superadmin@demo.kobbi.test`, and password `KobbiDemo2026!`.
The mock authentication service rejects incorrect credentials and opens the
matching dashboard. These are frontend fixtures, not production accounts.

Account contains explicit entries for the buyer dashboard, store-scoped seller dashboard
(`adire-atelier`), admin and superadmin workspaces, activity history and messages.
The five buyer tabs remain unchanged; administration is not a tab.

Dashboard sections use shared API read models and the catalogue money formatter.
The admin preview uses API-returned capabilities and selected permissions. Ordinary
demo admins cannot create administrators or grant privileges. Superadmin controls
create only demo admin accounts and grant allowlisted permissions; named management
events appear in the activity log. Switching demo roles is not authentication.

Messages include user–store, buyer support and store–admin support threads. Sender
name, role and time are visible. Delivery is explicitly in-memory, without read
receipts, push notifications or a production real-time connection. Failed sends
retry the same client message identifier. Demo messages and role changes reset
when the app restarts. Activity is a visible event timeline, not surveillance.

All demo workspaces display **Demo data**. No financial action or server authorization
is performed on-device. Production authentication, permission enforcement and
real-time delivery remain backend work. `WorkspaceApiProvider` accepts complete
API overrides for tests, without per-request mock fallbacks.

```bash
corepack pnpm --filter @kobbi/mobile typecheck
corepack pnpm --filter @kobbi/mobile test --runInBand
corepack pnpm --filter @kobbi/mobile lint
```

## HTTP workspace integration

`createHttpWorkspaceApis` in `src/features/dashboard/api/` accepts a configured
HTTPS `apiOrigin`, an asynchronous `getAccessToken` provider and optional fetch
and authenticated event transport implementations. Pass its complete return
value as `workspaceApis` to `KobbiApplicationProviders`. The origin must not
include `/api/v1`; the adapter adds that prefix using shared contract endpoints.
No source API origin or token storage is configured. Supply tokens from
Keychain/Keystore-backed secure storage; never AsyncStorage.
HTTP workspaces also require an explicit `authenticationService`; the provider
does not silently substitute seeded mock authentication for this configuration.

HTTP mode has no mock fallback and no fictional actor/role selector. The server
returns actors, capabilities, permissions and totals. Message requests contain
only conversation ID, body and the stable client send identifier, never sender
name or role. HTTP failures and invalid response envelopes fail visibly.
Permission updates and admin creation remain subject to server authorization.

Dashboard, conversation/message/activity, administrator/access/permission and
administrator-audit endpoints are frontend contracts, not proof that these
routes are deployed. Production implementations remain backend work. No socket
endpoint or protocol is invented: provide a separately authenticated, scoped
event transport to enable subscriptions, or use the explicit refresh actions.
The transport must authenticate securely and return an unsubscribe function.
No read receipts, presence or fake real-time delivery are provided.

Native builds belong in GitHub CI, not local dashboard validation. APK builds
remain blocked while the tracked Android project is absent.
