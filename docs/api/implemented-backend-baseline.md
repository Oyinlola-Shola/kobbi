# Implemented backend baseline

This snapshot compares mounted API routes, working backend layers and persisted
schema with the target contracts in [Backend API inventory](backend-api-inventory.md).

## Registered route coverage

`apps/api/routes/api.php` currently mounts authentication/account endpoints,
store creation/listing, name settings and owner-only appearance, permission-checked store-member
listing, invitations and acceptance, member role changes/deactivation, custom
store role management, store-scoped product drafts, product-image uploads and completion, and seller verification status/onboarding links. The route inventory marks these
individually. Routes for catalogue, inventory, checkout, payments, conversations
and dashboards are not mounted unless explicitly identified there. Their
presence in shared contracts or mock clients does not mean the API exists.

The real backend layers for mounted routes are in `app/Controllers/Api/V1`,
`app/Services`, `app/Interfaces`, `app/Repositories`, `app/Models` and
`app/Resources`. Feature coverage is in `tests/Feature/Api/V1` and
`tests/Feature/Services`. The `app/Services` tree also contains domain markers
and empty command/query directories; these are not implementations. End-to-end
integration against each actual client remains outstanding. Mobile still needs
a real HTTP auth adapter, secure token storage, API origin configuration and a
supported Turnstile challenge flow.

## Migration coverage

The tracked migrations include three Laravel infrastructure migrations, the
Sanctum token migration, six identity migrations (sessions, authenticator
secrets, account credentials, passkeys/challenges, user addresses and user
preferences), three store migrations (stores/members, connected accounts and appearance/slugs), and
tenancy migrations for store roles, permissions, and store member invitations,
plus media metadata and products. No variants, inventory, order, payment,
wallet/ledger, messaging or dashboard tables exist yet.

Two identity migrations share the `2026_12_12_000003` timestamp prefix. Laravel
loads both by filename; this inventory records that existing fact without
changing migration history.
