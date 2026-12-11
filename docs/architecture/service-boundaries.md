# Service boundaries

Each service owns its data. Other services read it through the owner's queries and change it through the owner's commands. The services marked with † have a detailed `README.md` in `apps/api/app/Services/<Service>/`.

| Service | Owns (tables) | Depends on (reads via queries) |
| --- | --- | --- |
| Auth | personal_access_tokens, sessions, password_reset_tokens | Users |
| Users † | users | — |
| UserProfiles | user_profiles | Users, media storage |
| UserAddresses | user_addresses | Users |
| UserPreferences | user_preferences | Users |
| Stores † | stores | Users, StoreMembers |
| StoreMembers † | store_members | Users, Stores, StoreRoles |
| StoreRoles | store_roles, store_permissions, store_role_permissions | — |
| StoreSettings | store_settings | Stores |
| StoreDomains | store_domains | Stores |
| StoreVerification | store_verifications | Stores, media storage |
| StoreSubscriptions | store_subscriptions (only if paid store plans are introduced) | Stores, Payments |
| Products † | products | Stores, Categories, Brands |
| ProductVariants | product_variants | Products |
| ProductImages | product_images (media references) | Products, media storage |
| Categories | categories, product_categories | — |
| Collections | collections, collection_products | Products |
| Brands | brands | — |
| Attributes | product_attributes, product_attribute_values | Products |
| Inventory † | inventory_items | ProductVariants, StockMovements |
| StockMovements | stock_movements (append-only) | Inventory |
| Carts † | carts | Stores, Users |
| CartItems | cart_items | Carts, ProductVariants |
| Checkouts † | (no tables; orchestrates) | Carts, Inventory, Discounts, Shipping, Orders, Payments |
| Orders † | orders, order_status_histories | Stores, Users |
| OrderItems | order_items | Orders, ProductVariants |
| Wishlists | wishlists | Products |
| ProductComparisons | product_comparisons | Products |
| Payments † | payment_providers, payment_transactions, payment_webhook_events | Orders, Reconciliation, Wallets |
| PaymentMethods | payment_methods | Payments |
| VirtualAccounts † | virtual_accounts, virtual_account_assignments | Stores |
| Wallets † | wallets, ledger_accounts, ledger_transactions, ledger_entries | Stores |
| WalletTransactions | (read model over ledger) | Wallets |
| Escrow † | escrow_records | Orders, OrderReceipts, Disputes, Wallets |
| Settlements † | settlements | Escrow, Wallets |
| Withdrawals † | withdrawal_requests | Wallets, RiskManagement |
| Refunds | refunds | Payments, Wallets, Orders |
| Disputes | disputes | Orders, Escrow |
| Reconciliation | reconciliation_records | Payments, Wallets |
| FinancialReports | (read models) | Wallets, Payments |
| Deliveries † | deliveries | Orders, Shipping |
| Shipping | shipping_options | Stores |
| DeliveryAddresses | (address snapshots on orders) | UserAddresses |
| DeliveryTracking | delivery_events | Deliveries |
| Fulfilment | (order status transitions) | Orders, Deliveries |
| OrderReceipts † | order_receipts | Orders, Deliveries, Disputes |
| Search | search index records | Products, Stores |
| Discovery † | (composition only) | ProductRanking, Advertising, Discounts, StoreRanking |
| ProductRanking † | product_ranking_signals, product_ranking_weights | Products, Inventory, Ratings, Orders |
| StoreRanking | store_ranking_signals | Stores, Ratings, Orders |
| Recommendations | recommendation records | RecentlyViewed, Orders |
| Trending | trending snapshots | Analytics |
| RecentlyViewed | recently_viewed_products | Products |
| Advertising † | (sponsored selection) | AdCampaigns, AdPlacements |
| AdCampaigns | advertising_campaigns, advertising_campaign_placements | Stores, Products, Payments, Wallets |
| AdPlacements | advertising_placements | — |
| AdImpressions | advertising_impressions | AdCampaigns |
| AdClicks | advertising_clicks | AdImpressions |
| AdConversions | advertising_conversions | AdClicks, Orders |
| Promotions | promotions | Stores |
| Discounts | discounts | Products, Stores |
| Coupons | coupons, coupon_redemptions | Discounts |
| Reviews | product_reviews | Orders (verified purchase) |
| Ratings | rating aggregates | Reviews |
| Questions, Answers | product_questions, product_answers | Products, StoreMembers |
| Conversations, Messages | conversations, messages | Users, Stores |
| Notifications | notifications | Users |
| Administration | (administrative commands) | all |
| Moderation | moderation_reports, moderation_actions | Products, Stores, Reviews, AdCampaigns |
| Reports | user reports | — |
| Analytics | analytics aggregates | Orders, AdImpressions |
| AuditLogs | audit_logs (append-only) | — |
| FraudPrevention | fraud_signals | Orders, Payments, Withdrawals |
| RiskManagement | risk limits | Stores |
| PlatformSettings | platform_settings | — |

## Rules

- Ledger tables belong to **Wallets**. Escrow, Settlements, Withdrawals, Refunds, and AdCampaigns post ledger transactions only through Wallets commands (`postLedgerTransaction`). They never insert ledger rows themselves.
- AuditLogs and StockMovements are append-only. They have no update or delete commands.
- Discovery and Checkouts are orchestration services. They compose other services and own no persistent tables of their own.
