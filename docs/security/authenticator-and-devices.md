# Authenticator and device management

The API supports six-digit time-based codes from Google Authenticator and compatible apps. Users must provide their current password to start setup. `POST /api/v1/auth/authenticator/setup` returns a secret and an `otpauth://` URI for local display or QR generation. This response must never be logged, cached, or sent to a third-party QR service. The setup expires after ten minutes.

`POST /api/v1/auth/authenticator/confirm` accepts `code`. A valid code activates the authenticator and signs out all existing sessions and mobile tokens. After activation, web and mobile password login require `code` alongside the password. Codes can be used only once, with a one-step clock-skew allowance. The secret is encrypted at rest. The setup, confirmation, and disable endpoints are rate limited.

`DELETE /api/v1/auth/authenticator` requires `password` and a fresh `code`, disables the authenticator, and signs out all devices. Recovery codes and an account-recovery process for a lost authenticator are not yet provided.

`GET /api/v1/auth/devices` lists active tracked browser sessions and unexpired mobile tokens. `DELETE /api/v1/auth/devices/sessions/{id}` and `DELETE /api/v1/auth/devices/tokens/{id}` revoke one credential belonging to the caller. A revoked browser session is rejected on its next authenticated request, even when Redis still holds the underlying session. Existing browser sessions created before the session registry was deployed must sign in again.

Browser sessions are tracked by a hash of the session identifier, not the cookie value. Sessions expire from the registry after the configured session lifetime without an authenticated API request, even if another web route keeps the underlying session alive. Expired sessions are neither listed nor accepted. Operational retention and pruning of old session registry entries should be configured before production.
