```mermaid
flowchart TB
    subgraph Clients["Client applications"]
        WebApp["Next.js 16.5.1 web application<br/>App Router · TypeScript"]
        MobileApp["React Native 0.89.0 mobile application<br/>TypeScript"]
        AdminWeb["Administration area<br/>(inside Next.js web application)"]
    end

    subgraph SharedContracts["Shared TypeScript packages"]
        ApiContracts["packages/api-contracts"]
        SharedTypes["packages/shared-types"]
    end

    subgraph Cloudflare["Cloudflare edge"]
        CloudflareDns["Cloudflare DNS"]
        CloudflareProxy["Cloudflare proxy · CDN cache · TLS"]
        CloudflareWaf["Cloudflare free WAF rules and rate limiting"]
        CloudflareTurnstile["Cloudflare Turnstile<br/>bot protection on sensitive forms"]
        CloudflareR2[("Cloudflare R2<br/>S3-compatible object storage")]
    end

    subgraph Vps["Kobbi VPS"]
        Nginx["Nginx reverse proxy"]

        subgraph LaravelApi["Laravel 13.46.0 API · PHP 8.5 · modular monolith"]
            Middlewares["Middlewares<br/>authentication · request context · rate limits"]
            Controllers["Controllers/Api/V1<br/>thin HTTP coordination"]
            Validators["Validators and DTOs"]
            Policies["Policies and gates<br/>store membership · permissions · administration"]

            subgraph ServiceLayer["app/Services (CQRS)"]
                IdentityServices["Identity<br/>Auth · Users · UserProfiles"]
                TenancyServices["Tenancy<br/>Stores · StoreMembers · StoreRoles"]
                CatalogueServices["Catalogue<br/>Products · Inventory · Categories"]
                ShoppingServices["Shopping<br/>Carts · Checkouts · Orders"]
                FinancialServices["Financial<br/>Payments · VirtualAccounts · Wallets · Escrow · Withdrawals"]
                DiscoveryServices["Discovery<br/>Search · ProductRanking · Discovery"]
                AdvertisingServices["Advertising<br/>AdCampaigns · AdPlacements · AdImpressions"]
                FulfilmentServices["Fulfilment<br/>Deliveries · OrderReceipts"]
                TrustServices["Trust<br/>Moderation · AuditLogs · FraudPrevention"]
            end

            Repositories["Repositories<br/>tenant-scoped database access"]
            StorageInterface["MediaStorageInterface"]
            PaymentInterface["PaymentProviderInterface<br/>VirtualAccountProviderInterface"]
            EventsLayer["Events and listeners"]
        end

        QueueWorkers["Laravel queue workers<br/>notifications · media · ad events · settlements"]
        Scheduler["Laravel scheduler<br/>reconciliation · campaign expiry · receipt fallback"]
        Postgres[("PostgreSQL<br/>single shared database · store_id boundary")]
        Redis[("Redis<br/>cache · queues · locks · rate limits")]
    end

    subgraph External["External providers"]
        Bachs["BACHs payment provider<br/>Connect: store accounts · direct charges · platform fees · payouts · virtual accounts · webhooks"]
        MailProvider["Mail provider"]
        PushProvider["Push notification provider"]
    end

    WebApp -- "uses" --> ApiContracts
    MobileApp -- "uses" --> ApiContracts
    ApiContracts --> SharedTypes
    AdminWeb --- WebApp

    WebApp -- "HTTPS /api/v1" --> CloudflareDns
    MobileApp -- "HTTPS /api/v1" --> CloudflareDns
    CloudflareDns --> CloudflareProxy --> CloudflareWaf --> Nginx
    CloudflareTurnstile -. "token verified by Laravel" .-> Middlewares

    Nginx --> Middlewares --> Controllers
    Controllers --> Validators
    Controllers --> Policies
    Controllers -- "commands and queries" --> ServiceLayer
    ServiceLayer --> Repositories --> Postgres
    ServiceLayer --> StorageInterface
    ServiceLayer --> PaymentInterface
    ServiceLayer -- "dispatch domain events" --> EventsLayer
    EventsLayer -- "queue jobs" --> Redis
    Redis --> QueueWorkers
    QueueWorkers --> ServiceLayer
    Scheduler --> ServiceLayer
    ServiceLayer -- "locks · cache" --> Redis

    StorageInterface -- "R2 adapter · signed URLs" --> CloudflareR2
    WebApp -. "direct signed upload" .-> CloudflareR2
    MobileApp -. "direct signed upload" .-> CloudflareR2

    PaymentInterface -- "BACHs adapter" --> Bachs
    Bachs -- "signed webhooks" --> Nginx
    QueueWorkers --> MailProvider
    QueueWorkers --> PushProvider
```
