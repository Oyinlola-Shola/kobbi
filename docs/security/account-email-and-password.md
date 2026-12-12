# Account email and password flows

These endpoints share the authentication limit of 10 requests per IP per minute. Configure a distributed cache for limits in production. Registration does not automatically send verification; an authenticated client requests it explicitly. Unverified users are not currently barred from other endpoints.

| Method and path | Authentication | JSON body | Success |
| --- | --- | --- | --- |
| `POST /api/v1/auth/email/verification/request` | Required | Empty | `202` |
| `POST /api/v1/auth/email/verification` | Required | `token` | `204` |
| `POST /api/v1/auth/password/reset/request` | None | `email` | `202` |
| `POST /api/v1/auth/password/reset` | None | `email`, `token`, `password`, `password_confirmation` | `204` |
| `POST /api/v1/auth/password/change` | Required | `currentPassword`, `password`, `password_confirmation` | `204` |

New passwords follow registration's 12-character minimum and 72-byte maximum. Invalid, expired, wrong-user, and already-used link credentials return `422`. Reset requests return the same `202` body for known and unknown addresses and enqueue an encrypted job before looking up the account. Configure a non-synchronous queue and run workers in production; the `sync` queue exposes account-dependent response timing. IP rate limiting does not completely prevent enumeration or abuse. There is no Turnstile requirement on these endpoints.

Set `ACCOUNT_VERIFICATION_URL` and `ACCOUNT_PASSWORD_RESET_URL` to trusted HTTPS frontend URLs without fragments. The service appends `#email=...&token=...`; the frontend must extract these values, immediately remove the fragment from browser history, and submit tokens in HTTPS request bodies, never URL paths or queries. Verification must be submitted while authenticated as the intended account. Avoid third-party scripts and analytics on these pages; prevent them from recording fragments or form bodies. Neither the API nor its proxies, telemetry, mail provider, or frontend should log request bodies, links, or tokens.

Use a real non-logging mail transport configured via Laravel's `MAIL_*` settings. The default `log` transport, and composite mailers such as `failover`, are rejected for transactional mail because they could log credentials; the `array` transport is for tests only. A generic warning is logged when configuration or delivery fails without a recipient, credential, link, or exception. Monitor those warnings, queue workers, failed jobs, and mail-provider delivery independently. A `202` does not confirm delivery. Reset jobs contain an encrypted email address, not the credential; the worker creates the credential at delivery time. Verification delivery is synchronous. TLS, mail-provider security, sender authentication, and suitable queue/transport reliability are deployment responsibilities.

Credentials are 256-bit random values stored only as SHA-256 hashes, bound to user, email, and purpose; they expire after 60 minutes and are consumed atomically. Issuing another link replaces the prior link for that purpose. Changing an email address invalidates existing links and clears verification. Password reset and change invalidate all reset links, delete all Sanctum personal access tokens, rotate the remember token, and revoke registered browser sessions. Protected routes using `VerifyAuthenticationSession` reject those browser sessions on their next request; Redis session entries themselves are not deleted. Clients must sign in again. Concurrent in-flight requests already past authentication may still complete.
