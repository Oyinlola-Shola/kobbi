# Modular monolith

Kobbi is **one deployable Laravel application with one PostgreSQL database**. The business domains in `app/Services/` are logical boundaries, not separate applications.

## Why a modular monolith

- Financial operations need ACID transactions across orders, escrow, and ledger entries. In one database, a single transaction can provide that.
- The team and traffic do not justify the operational cost of distributed systems.
- Clear service boundaries keep the code changeable. A domain can be extracted later only if a measured need appears.

## Rules

1. Do not create microservices, separate deployables, or per-store databases.
2. Each service owns its tables. Other services read them through that service's queries and change them through its commands.
3. Cross-service side effects that do not need to be atomic use events and listeners (for example "order paid" triggers a seller notification).
4. Cross-service changes that **must** be atomic (for example creating an order, reserving stock, and recording a payment initialization) are coordinated by one command. It calls the other services' commands inside one database transaction.
5. Shared infrastructure (repositories, provider adapters, configs) stays in the centralized layers, not inside individual services.
6. Do not create the folder name `Modules`. Business domains are always `Services`.

## Service groups

| Group | Services |
| --- | --- |
| Identity | Auth, Users, UserProfiles, UserAddresses, UserPreferences |
| Tenancy | Stores, StoreMembers, StoreRoles, StoreSettings, StoreDomains, StoreVerification, StoreSubscriptions |
| Catalogue | Products, ProductVariants, ProductImages, Categories, Collections, Brands, Attributes, Inventory, StockMovements |
| Shopping | Carts, CartItems, Checkouts, Orders, OrderItems, Wishlists, ProductComparisons |
| Financial | Payments, PaymentMethods, VirtualAccounts, Wallets, WalletTransactions, Escrow, Settlements, Withdrawals, Refunds, Disputes, Reconciliation, FinancialReports |
| Fulfilment | Deliveries, Shipping, DeliveryAddresses, DeliveryTracking, Fulfilment, OrderReceipts |
| Discovery | Search, Discovery, ProductRanking, StoreRanking, Recommendations, Trending, RecentlyViewed |
| Advertising | Advertising, AdCampaigns, AdPlacements, AdImpressions, AdClicks, AdConversions, Promotions, Discounts, Coupons |
| Engagement | Reviews, Ratings, Questions, Answers, Conversations, Messages, Notifications |
| Trust | Administration, Moderation, Reports, Analytics, AuditLogs, FraudPrevention, RiskManagement, PlatformSettings |

See [service-boundaries.md](service-boundaries.md) for data ownership and dependencies.
