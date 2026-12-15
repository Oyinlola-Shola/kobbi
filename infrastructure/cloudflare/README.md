# Cloudflare

| Service | Use in Kobbi | Setup |
| --- | --- | --- |
| DNS | Proxied `A` or `AAAA` records for the web and API hosts pointing at the VPS | Origin certificate installed on Nginx; SSL mode "Full (strict)" |
| Proxy, CDN, WAF | TLS termination, caching of static assets and public media, basic WAF and rate rules | Do not cache `/api/*` responses except explicit public discovery endpoints with `Cache-Control` headers set by Laravel |
| Turnstile | Registration, login, password reset | Site key in `NEXT_PUBLIC_TURNSTILE_SITE_KEY`, secret in `TURNSTILE_SECRET_KEY` (API) |
| R2 | `kobbi-public-media` (served through a custom domain), `kobbi-private-media` (signed URLs only), `kobbi-backups` (private) | Create the two media buckets and keep their API disks separate. Uploads pass through `r2-upload-worker`, which checks the signed API grant and exact byte count before writing to R2. |

The Worker package at `infrastructure/cloudflare/r2-upload-worker` is built and contract-tested by GitHub Actions. Set `CLOUDFLARE_DEPLOYMENT_ENABLED=true`, the Worker secret `UPLOAD_GRANT_SECRET`, and repository variable `MEDIA_UPLOAD_ALLOWED_ORIGINS`. Set the API values `MEDIA_UPLOAD_GATEWAY_URL` and `MEDIA_UPLOAD_GRANT_SECRET` to the Worker origin and the same secret. Cloudflare deployments use the `cf` CLI and require `CLOUDFLARE_API_TOKEN` and `CLOUDFLARE_ACCOUNT_ID` in GitHub Actions secrets.

Free-plan allowances and limits change over time. Check them before depending on a feature; see [`../../docs/deployment/deployment-architecture.md`](../../docs/deployment/deployment-architecture.md).

The `nginx/kobbi.conf` placeholders `${KOBBI_WEB_HOST}` and `${KOBBI_API_HOST}` are filled with `envsubst` at deployment time.
