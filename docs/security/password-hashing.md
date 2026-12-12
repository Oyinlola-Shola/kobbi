# Password hashing

New and changed passwords use Argon2id with a default memory cost of 19,456 KiB, two iterations, and one thread. Tune `ARGON_MEMORY`, `ARGON_TIME`, and `ARGON_THREADS` only after benchmarking production hardware and capacity; OWASP recommends at least those defaults. PHP must support Argon2id in every API, queue, and command-line runtime.

Existing bcrypt hashes remain verifiable during migration. After a successful password login and, when enabled, authenticator verification, the password is rehashed as Argon2id inside the authentication transaction. Failed passwords and failed authenticator codes never trigger migration. Passwords are never decrypted or bulk-converted. Users who have not signed in or reset their passwords retain their existing hash until they do.

For compatibility during migration, Laravel's hash algorithm verification is disabled for Argon2id checks so PHP's password verifier can also verify existing bcrypt hashes. Password creation always uses the configured Argon2id driver. Password inputs remain limited to 72 UTF-8 bytes consistently with existing bcrypt accounts until that compatibility rule can be changed safely across registration, reset, change, and login.

Sanctum may invalidate other browser sessions when a password hash changes, including when a legacy hash is upgraded. Mobile tokens are not revoked solely by a transparent hash upgrade. Password reset and change revoke existing credentials.
