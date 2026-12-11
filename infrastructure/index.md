# Infrastructure

The deployment architecture is described in [`../docs/deployment/deployment-architecture.md`](../docs/deployment/deployment-architecture.md).

| Directory | Contents |
| --- | --- |
| [`cloudflare/`](cloudflare/README.md) | DNS, proxy, Turnstile, and R2 bucket setup |
| [`docker/`](docker/) | `docker-compose.development.yml` for local PostgreSQL and Redis |
| [`nginx/`](nginx/) | `kobbi.conf`: reverse proxy for the web and API hosts on the VPS |
| [`postgres/`](postgres/README.md) | Database provisioning, roles, and backup policy |
| [`redis/`](redis/README.md) | Redis usage and hardening |
| [`scripts/`](scripts/) | Server provisioning scripts (none yet) |
| [`monitoring/`](monitoring/README.md) | Health checks, logs, and alerting |

Secrets are never committed here. Every value comes from environment variables or the server's secret store.
