# Marketplace implementation traceability

The [registered route inventory](registered-routes.md) maps each method and path to its controller. Controllers validate requests and delegate to commands or queries in `apps/api/app/Services`. Repository contracts live in `app/Interfaces` and implementations in `app/Repositories`. Request validators live in `app/Validators` and response resources in `app/Resources`. Domain migrations live under `database/migrations`.

| Capability | Service and repository ownership | Schema and verification |
| --- | --- | --- |
| Authentication and user account | Authentication, Users, UserAddresses, UserPreferences, Notifications, UserActivity | Identity and engagement migrations, authentication and user feature tests |
| Search, comparison, discovery | Search, ProductComparisons, Discovery, CatalogueSearchRepositoryInterface, PublicCatalogueRepositoryInterface | Catalogue and engagement migrations, CatalogueSearchTest and DiscoveryFeedTest |
| Reviews and questions | Reviews, Questions, Answers, ProductReviewRepositoryInterface, ProductQuestionRepositoryInterface | Catalogue review and question migrations, catalogue feature tests |
| Store settings and access | Stores, StoreMembers, StoreRoles, StoreSettings, StoreManagementRepositoryInterface, StoreAccessRepositoryInterface | Stores and tenancy migrations, StoreManagementTest |
| Verification and selling | StoreVerification, StoreSellingEligibility, StoreConnectedAccountRepositoryInterface | Store verification migrations, provider adapter and store feature tests |
| Catalogue and inventory | Products, ProductVariants, ProductImages, Collections, Inventory, InventoryRepositoryInterface, ProductPublicationRepositoryInterface | Catalogue and inventory migrations, product lifecycle, StoreInventoryTest and concurrent reservation tests |
| Carts, checkout and orders | Carts, CartItems, Checkouts, Orders, BuyerCartRepositoryInterface, OrderRepositoryInterface | Shopping migrations, BuyerCartTest and CheckoutTest |
| Payments and escrow | Payments, Reconciliation, Escrow, Wallets, PaymentSettlementRepositoryInterface, PaymentFeeRecoveryRepositoryInterface, WalletLedgerRepositoryInterface | Financial migrations, PaymentWebhookTest, FinancialWorkflowTest and WalletLedgerTest |
| Withdrawals and settlements | Withdrawals, Settlements, WithdrawalRepositoryInterface, SettlementStatementRepositoryInterface | Financial migrations, StoreWithdrawalTest |
| Delivery, disputes and risk | Fulfilment, OrderReceipts, Disputes, Refunds, RiskManagement, OrderDisputeRepositoryInterface, OrderRefundRepositoryInterface, OrderRiskHoldRepositoryInterface | Fulfilment and financial migrations, CheckoutTest and FinancialWorkflowTest |
| Advertising | AdCampaigns, Advertising, AdvertisingCampaignRepositoryInterface, AdvertisingPlacementRepositoryInterface | Advertising migrations, StoreAdvertisingCampaignTest |
| Messaging and support | Conversations, Messages, Reports, ConversationMessageRepositoryInterface, ConversationSupportRepositoryInterface | Communication migrations, ConversationMessagesTest and ConversationSupportTest |
| Administration | Administration, Moderation, AuditLogs, PlatformAccessRepositoryInterface, PlatformAdministratorRepositoryInterface | Administration migrations, AdministrationReadTest, PlatformRestrictionsTest and PlatformAdministratorTest |

All repository names in the table are interfaces. The [completion audit](pr21-completion-audit.md) records outstanding requirements and deployment boundaries. Run the full PostgreSQL suite and the repository validators for each change. Hosted CI must be checked against the current PR head.
