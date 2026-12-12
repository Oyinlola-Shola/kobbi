# Post-quantum transition

Kobbi is not yet a post-quantum-secure system. Argon2id is a password hashing algorithm, not a post-quantum public-key algorithm. TOTP and WebAuthn passkeys have different security properties: currently supported passkey signatures are conventional and must not be described as quantum-resistant.

Password storage and legacy bcrypt migration are described in [password-hashing.md](password-hashing.md).

## Transport

Cloudflare documents hybrid X25519MLKEM768 key agreement for TLS 1.3 when both peers support it. Deployment must verify negotiation independently for the browser-to-Cloudflare and Cloudflare-to-origin connections. TLS certificates and signatures have separate migration requirements. Client compatibility, mobile connections, third-party payment providers, internal connections, and backups must also be assessed; configuring one connection does not protect the others.

Before requiring hybrid negotiation, inventory client and origin support, test in staging, monitor the negotiated groups, and establish a rollback plan. Do not silently downgrade certificate verification or deploy experimental cryptography. Nginx, OpenSSL, certificate tooling, Cloudflare account settings, and upstream providers must support the selected configuration. The repository does not currently enforce or prove hybrid negotiation.

For Cloudflare-to-origin connections, check [Cloudflare's origin guidance](https://developers.cloudflare.com/ssl/post-quantum-cryptography/pqc-to-origin/). Automatic key exchange can prefer hybrid negotiation when the origin supports it. A strict hybrid requirement can cause 525 errors for incompatible origins, so it must not be enabled without a verified rollout. The documented `bssl client -connect <origin>:443 -curves X25519MLKEM768` check can confirm the origin's negotiated group; run it against the real origin after staging deployment. Origin-facing ML-DSA certificates require supported tooling and separate configuration.

## Identity and application cryptography

- Inventory asymmetric certificates, passkey algorithms, deployment signing keys, service credentials, and their rotation and expiry.
- Follow NIST-standardized ML-KEM for key establishment and ML-DSA for signatures when supported by the relevant protocols and maintained libraries. They are not interchangeable.
- Continue established WebAuthn verification, including origin, relying party ID, challenge, and user verification. Do not invent a post-quantum passkey scheme or claim compatibility before standards and authenticators support it.
- Assess encrypted database fields, session storage, and backups separately; protect and rotate keys and test restoration.
- Record actual negotiated algorithms and dependency versions in deployment evidence; test fallback and incident response.

## References

- [Cloudflare post-quantum cryptography](https://developers.cloudflare.com/ssl/post-quantum-cryptography/)
- [NIST FIPS 203: ML-KEM](https://csrc.nist.gov/pubs/fips/203/final)
- [NIST FIPS 204: ML-DSA](https://csrc.nist.gov/pubs/fips/204/final)
- [OWASP password storage guidance](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html)
