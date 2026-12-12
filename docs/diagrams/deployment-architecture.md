```mermaid
flowchart TB
    subgraph Users["Users and distribution"]
        Browser["Buyer and seller browsers"]
        MobileDevices["iOS and Android devices"]
        AppStores["Apple App Store and Google Play<br/>React Native release builds"]
    end

    subgraph CloudflareHosted["Cloudflare-hosted services"]
        Dns["Cloudflare DNS<br/>kobbi domain records"]
        EdgeProxy["Cloudflare proxy<br/>TLS · CDN caching of static assets · free WAF and rate rules"]
        Turnstile["Cloudflare Turnstile"]
        R2[("Cloudflare R2 buckets<br/>public media bucket · private documents bucket")]
        R2PublicDomain["R2 custom domain for public media<br/>cached at the edge"]
    end

    subgraph VpsHosted["Kobbi VPS (Docker Compose)"]
        NginxProxy["Nginx<br/>TLS origin certificate · routing · request limits"]

        subgraph WebRuntime["Next.js runtime"]
            NextServer["Next.js 16.5.1 server<br/>node · SSR and route handlers"]
        end

        subgraph ApiRuntime["Laravel runtime"]
            PhpFpm["Laravel 13.46.0 on PHP-FPM 8.5"]
            QueueWorker["Queue workers<br/>php artisan queue:work redis"]
            SchedulerProcess["Scheduler<br/>php artisan schedule:work"]
        end

        subgraph DataServices["Data services (not publicly exposed)"]
            Postgres[("PostgreSQL<br/>private network only")]
            Redis[("Redis<br/>private network only")]
        end

        Backups["Encrypted PostgreSQL backups<br/>to a private R2 bucket"]
        Monitoring["Monitoring and log shipping<br/>(infrastructure/monitoring)"]
    end

    subgraph ExternalServices["External services"]
        BachsProvider["BACHs payment provider"]
        MailService["Mail provider"]
        PushService["Push notification provider"]
    end

    Browser --> Dns
    MobileDevices --> Dns
    AppStores --> MobileDevices
    Dns --> EdgeProxy
    EdgeProxy -- "kobbi web domain" --> NginxProxy
    EdgeProxy -- "api domain" --> NginxProxy
    Turnstile -. "token issued in browser, verified by API" .-> PhpFpm

    NginxProxy -- "web host" --> NextServer
    NginxProxy -- "api host" --> PhpFpm
    NextServer -- "server-side API calls" --> PhpFpm

    PhpFpm --> Postgres
    PhpFpm --> Redis
    QueueWorker --> Postgres
    QueueWorker --> Redis
    SchedulerProcess --> Redis
    SchedulerProcess --> Postgres

    PhpFpm -- "S3 API: signed URLs, metadata checks" --> R2
    Browser -. "direct signed upload" .-> R2
    MobileDevices -. "direct signed upload" .-> R2
    R2 --> R2PublicDomain --> Browser
    Postgres --> Backups --> R2

    PhpFpm --> BachsProvider
    BachsProvider -- "webhooks via Cloudflare and Nginx" --> EdgeProxy
    QueueWorker --> MailService
    QueueWorker --> PushService
    WebRuntime --> Monitoring
    ApiRuntime --> Monitoring
```
