# Kobbi mobile

The React Native 0.89.0 (TypeScript) application for Kobbi buyers and sellers.

```bash
pnpm --filter @kobbi/mobile start
pnpm --filter @kobbi/mobile android
cd ios && bundle install && bundle exec pod install && cd .. && pnpm --filter @kobbi/mobile ios
```

Rules: [`AGENTS.md`](AGENTS.md). Architecture: [`../../docs/architecture/mobile-architecture.md`](../../docs/architecture/mobile-architecture.md).

## Demo workspaces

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

All workspaces display **Demo data**. No financial action or server authorization
is performed on-device. Production authentication, permission enforcement and
real-time delivery remain backend work. `WorkspaceApiProvider` accepts complete
API overrides for tests, without per-request mock fallbacks.

```bash
corepack pnpm --filter @kobbi/mobile typecheck
corepack pnpm --filter @kobbi/mobile test --runInBand
corepack pnpm --filter @kobbi/mobile lint
```

Native builds belong in GitHub CI, not local dashboard validation.
