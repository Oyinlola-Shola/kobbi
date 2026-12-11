# Cloudflare

| Service | Use in Kobbi | Setup |
| --- | --- | --- |
| DNS | Proxied `A` or `AAAA` records for the web and API hosts pointing at the VPS | Origin certificate installed on Nginx; SSL mode "Full (strict)" |
| Proxy, CDN, WAF | TLS termination, caching of static assets and public media, basic WAF and rate rules | Do not cache `/api/*` responses except explicit public discovery endpoints with `Cache-Control` headers set by Laravel |
| Turnstile | Registration, login, password reset | Site key in `NEXT_PUBLIC_TURNSTILE_SITE_KEY`, secret in `TURNSTILE_SECRET_KEY` (API) |
| R2 | `kobbi-public-media` (served through a custom domain), `kobbi-private-media` (signed URLs only), `kobbi-backups` (private) | Create an R2 API token scoped to these buckets; configure CORS on media buckets to allow `PUT` from the web origin for signed uploads |

Free-plan allowances and limits change over time. Check them before depending on a feature; see [`../../docs/deployment/deployment-architecture.md`](../../docs/deployment/deployment-architecture.md).

The `nginx/kobbi.conf` placeholders `${KOBBI_WEB_HOST}` and `${KOBBI_API_HOST}` are filled with `envsubst` at deployment time.
