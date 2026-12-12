# Passkeys

Kobbi uses WebAuthn discoverable credentials with required user verification for registration and every authentication. The server verifies ceremonies with `web-auth/webauthn-lib`; it never accepts a client assertion that a user was verified. A valid signed user-verified assertion is an alternative to a password and an enabled authenticator code. No attestation trust policy is configured: the UV flag depends on the authenticator reporting verification honestly, and this is not a hardware or device-integrity guarantee.

## Deployment

Set `PASSKEY_RP_ID` to the stable relying-party domain, `PASSKEY_RP_NAME` to its display name, and `PASSKEY_ALLOWED_ORIGINS` to the exact comma-separated origins permitted to use it. For example, an RP ID of `example.com` can allow `https://shop.example.com` and `https://admin.example.com`. Do not include paths, trailing slashes or wildcard origins. Missing or invalid settings fail closed with 503. HTTPS is required except for `http://localhost` when the RP ID is `localhost`. Only add trusted origins: each can authenticate users of that RP.

Android native credentials may use an explicitly allowed `android:apk-key-hash:<base64url-sha256>` origin. Configure the Android package, signing certificate and Digital Asset Links for the RP domain before enabling it; changing a signing certificate requires updating the allowed origin and association. iOS apps need the appropriate associated-domain configuration. Platform clients must use their operating system's WebAuthn APIs and preserve the returned WebAuthn JSON fields.

Options expire after five minutes. Every ceremony submitted with the correct binding consumes its challenge before verification, including failed verification attempts. Expired challenges are removed opportunistically on issuance. Registration challenges are bound to the initiating session or token and are invalidated on password reset or change and MFA enable or disable. Login session challenges are bound to the initiating first-party session; token challenges cannot be exchanged for a web session. Challenge and credential options are sensitive transient values and must not be cached.

## API

All paths start with `/api/v1`. Obtain a Sanctum session or token before management operations. Registration and deletion require the current password and, if enabled, a fresh six-digit authenticator `code`. Reauthentication is rate limited.

1. `POST /auth/passkeys/registration/options` with `password` and optional `code` returns `data.challengeId` and `data.publicKey`.
2. Invoke the platform credential creation API using `publicKey`; submit its WebAuthn JSON representation as `credential`, with `challengeId` and a user-chosen `label`, to `POST /auth/passkeys/registration`. Success is 204; a duplicate credential is 409.
3. `GET /auth/passkeys` lists the authenticated user's credential IDs, labels, creation times and last-use times. It does not expose public keys or authenticator data. `DELETE /auth/passkeys/{id}` with `password` and optional `code` removes only that user's credential and returns 204.

For sign-in, choose `session` for a first-party Sanctum web session or `token` for a bearer token. `POST /auth/passkeys/login/{mode}/options` returns `data.challengeId` and `data.publicKey`. Invoke the platform assertion API and send its WebAuthn JSON as `credential` with `challengeId` and a `turnstileToken` to `POST /auth/passkeys/login/{mode}`. The token mode also requires `deviceName` and returns `data.token` once; store it in secure platform storage. Session mode returns `data.user`. Session mode requires the same stateful session and CSRF protections as password login.

Each options and verification endpoint shares the authentication rate limiter. The verification endpoint requires server-validated Turnstile. Credential signature counters and backup state are persisted atomically with successful authentication. Authenticators that always report a zero counter cannot provide counter-based clone detection. Deleting a passkey does not revoke sessions or tokens already issued; use device management to revoke those.

Session and token issuance acquires the same user-row lock used by authenticator enrollment, then locks and rechecks the credential before validating the assertion and issuing credentials. Enrollment therefore either revokes an earlier passkey login or completes before a later user-verified login is issued.

Finishing passkey registration also holds the user lock and rechecks that the initiating request's session or token remains active before saving the credential. This prevents a request authenticated before an MFA enrollment or credential revocation from adding a passkey after revocation.

Device deletion and logout take the same user lock before revoking their session or token. If revocation wins, an in-flight registration fails its active-credential recheck; if registration wins, its credential was added before revocation. Removing a device does not remove a passkey that was already registered.
