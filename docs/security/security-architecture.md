# Security architecture

## Principles

- The backend is the only authority. Frontend checks are a usability aid, never a security control.
- Deny by default. Every store-owned operation requires an authenticated User, a store-scoped lookup, and a policy check.
- Money moves only on verified, reconciled, idempotent, audited operations.

## Controls

| Threat | Control | Where |
| --- | --- | --- |
| Invalid input | Form requests and validators on every endpoint; DTOs instead of raw request arrays | `app/Validators`, `app/Dtos` |
| Broken authorization | Policies with `verifyStoreMemberHasPermission`; separate administrative permissions | `app/Policies`, StoreMembers |
| IDOR / cross-store access | Repository methods scoped by `storeId`; 404 for foreign records; composite foreign keys | `app/Repositories`, database |
| Mixed-store checkout | Backend store consistency validation and database constraints | Checkouts, database |
| Forged payment success | Only verified provider events change balances; client callbacks are status refresh triggers | Payments |
| Forged webhooks | HMAC-SHA256 over `"{timestamp}.{raw_body}"` (`X-Bachs-Signature-V2`), constant-time comparison, a 300-second timestamp tolerance, and rejection with `400` | `BachsWebhookSignatureVerifier`, Payments webhook controller |
| Duplicate processing | Unique provider event ids, idempotency keys, Redis locks, row locks | Payments, Wallets, Withdrawals |
| Race conditions on balances | Database transactions with `SELECT ... FOR UPDATE` on ledger accounts | `app/Databases`, Wallets |
| Withdrawing locked funds | Withdrawals draw only on `store_withdrawable`; non-negative balance checks. At BACHs, store accounts have a `manual` payout schedule and their dashboard money switches off, so only Kobbi can create payouts | Withdrawals, Wallets, `BachsConnectedAccountProvider` |
| Ledger tampering | Append-only ledger and audit tables (database triggers); reversing entries only | Database |
| Account data leakage | Masked virtual account numbers; `finance.manage` required for full details; encrypted sensitive columns (Laravel `encrypted` cast) | VirtualAccounts, Resources |
| Secrets in logs | Do not log request bodies on payment and authentication routes; redact `Authorization`, tokens, signatures, and account numbers | Logging configuration, middleware |
| Malicious uploads | MIME and extension allow-lists, size limits, verified after upload by checking object metadata; private bucket for documents | Media upload flow |
| Private file exposure | Private objects only through short-lived signed URLs after a policy check | `MediaStorageInterface` |
| Brute force and abuse | Laravel named rate limiters (Redis): 10 authentication requests per minute per IP and 5 authenticated API requests per minute per user and IP; Cloudflare rate rules; Turnstile on authentication forms | Middleware, Cloudflare |
| Session and token theft | Sanctum; HTTP-only secure cookies for the web; Keychain or Keystore for mobile tokens; token revocation on logout and password change | Auth |
| Misleading advertising | Sponsored items always flagged `isSponsored` and labelled in the UI; organic ranking separated | ProductRanking, Advertising |
| Insider misuse | Audit logs for administrative, membership, financial, and settings changes | AuditLogs |

## Card data

Kobbi does not store, process, or log card numbers. Card entry happens on the payment provider's side. If a future provider integration requires anything else, it needs a documented compliance review first.

## Secrets

- Secrets live only in environment variables on the server and in the deployment secret store. `.env.example` files contain placeholders only.
- Business code reads configuration through `config()` and `app/Configs`. Only files in `config/` call `env()`, so `php artisan config:cache` works safely.
- Rotate the BACHs webhook secret and R2 keys through configuration, without code changes.

## Authentication implementation status

Registration, session and token login, email verification, password recovery, authenticator codes, device revocation, and passkeys have API implementations. See the [API overview](../api/api-overview.md) and linked security documents for configuration and limitations. Email verification is not currently enforced for other operations. Recovery codes remain unimplemented. The web app has sign-in, create-account, forgot-password, and device pages that call these endpoints (`apps/web/src/services/authenticationApi.ts`); the mobile app uses a mock authentication adapter until secure token storage is chosen. Turnstile verification is mandatory for registration and password login and fails closed when unconfigured. Configure trusted frontend origins and secure production cookies before deployment.

Password hashing and the post-quantum migration have different goals; see [password hashing](password-hashing.md) and the [post-quantum transition](post-quantum-transition.md). The system must not be described as fully post-quantum-secure.

## Required security tests

Covered in `apps/api/tests/index.md`: cross-store access rejection, permission enforcement, mixed-store checkout rejection, webhook signature rejection, duplicate webhook protection, ledger balance invariants, locked and withdrawable separation, and withdrawal over-limit rejection.
