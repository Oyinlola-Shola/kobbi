# Capability verification evidence

The registered endpoint and controller inventory is in [registered routes](registered-routes.md). The dependency inventories [1](route-evidence-1.md), [2](route-evidence-2.md) and [3](route-evidence-3.md) identify the validators, injected operations, repository bindings and controller resources for each route. A dash means no dedicated component was injected or named in the controller method. Some operations validate through shared requests or return JSON directly. These inventories establish wiring, while the tests below exercise behavior.

Paths in the schema column are relative to `apps/api/database/migrations`. Test names are relative to `apps/api/tests/Feature`. Store operations resolve resources with the store identifier and check current permissions in their repositories. Buyer operations use the authenticated user. Administration operations require platform permissions.

| Capability | Schema directory | Authorization and behavioral tests |
| --- | --- | --- |
| Registration, login, verification and reset | `identity`, root users and tokens | Public credentials use authentication throttling and Turnstile where required. `Api/V1/AuthenticationTest.php`, `Api/V1/AccountCredentialTest.php`, `Api/V1/AccountMailFailureTest.php` |
| Sessions, tokens, TOTP and passkeys | `identity` | Owned credentials and session revocation. `Api/V1/AuthenticationSessionTest.php`, `Api/V1/AuthenticatorTest.php`, `Api/V1/PasskeySecurityTest.php`, `Api/V1/PasskeyConcurrencyTest.php` |
| Profile, addresses and preferences | `identity`, `engagement` | Current user only. `Api/V1/UserProfileTest.php`, `Api/V1/UserAddressTest.php`, `Api/V1/UserPreferencesTest.php` |
| Public search, comparison and taxonomy | `catalogue`, `stores` | Public eligibility and public media. `Api/V1/Catalogue/CatalogueSearchTest.php`, `Api/V1/Catalogue/CatalogueTaxonomyTest.php` |
| Reviews and Q&A | `catalogue`, `shopping` | Persisted purchase eligibility, store answer permission and moderation. `Api/V1/Catalogue/CatalogueSearchTest.php` and `Api/V1/Stores/CheckoutTest.php` |
| Discovery and personalization | `engagement`, `catalogue` | Public organic results and explicit user consent. `Api/V1/Catalogue/DiscoveryFeedTest.php` |
| Sponsored placements and events | `advertising`, `financial` | Approved funded campaigns, signed serving tokens and deduplicated events. `Api/V1/Stores/StoreAdvertisingCampaignTest.php` |
| Store settings, roles and members | `stores`, `tenancy` | Current store membership and permission checks, protected owner role. `Api/V1/Stores/StoreManagementTest.php` |
| Verification and selling eligibility | `stores`, `media`, `financial` | Owner evidence, platform review and provider controls. `Api/V1/SellerVerificationTest.php`, `Api/V1/SellerOnboardingTest.php` |
| Products, variants and collections | `catalogue`, `media` | Store-scoped management and publication checks. `Api/V1/Catalogue/ProductDraftTest.php`, `Api/V1/Catalogue/ProductPublicationTest.php`, `Api/V1/Catalogue/ProductVariantLifecycleTest.php`, `Api/V1/Catalogue/StoreCollectionTest.php` |
| Inventory and movements | `inventory` | Store permissions and row locks. `Api/V1/Catalogue/StoreInventoryTest.php`, `Services/Inventory/ConcurrentStockReservationTest.php`, `Services/Inventory/StockReservationCommandsTest.php` |
| Carts and checkout | `shopping`, `inventory` | Owned cart and address, single store, atomic reservation and idempotency. `Api/V1/Stores/BuyerCartTest.php`, `Api/V1/Stores/CheckoutTest.php`, `Api/V1/Stores/ConcurrentCheckoutTest.php`, `Api/V1/Stores/CheckoutExpirationTest.php` |
| Orders and fulfilment | `shopping`, `fulfilment` | Buyer ownership or store order permissions. Receipt is buyer-only. `Api/V1/Stores/CheckoutTest.php`, `Services/Payments/FinancialWorkflowTest.php` |
| Payments and webhooks | `financial` | Buyer-owned initialization, raw signature verification and provider verification before posting. `Api/V1/Stores/PaymentWebhookTest.php`, `Api/V1/Stores/PaymentInitializationExpiryTest.php`, `Apis/Bachs/BachsPaymentProviderTest.php` |
| Ledger, escrow and reconciliation | `financial`, `fulfilment` | Immutable postings, receipt and holds, platform balance checks, finance permissions. `Services/Wallets/WalletLedgerTest.php`, `Services/Payments/FinancialWorkflowTest.php`, `Services/Payments/PlatformEscrowBalanceTest.php` |
| Store opening fees | `financial` | Owner-only checkout, verified provider payment, subscription lifecycle and immutable revenue posting. `Api/V1/Stores/StoreOpeningPaymentTest.php`, `Api/V1/Stores/StoreSubscriptionTest.php`, `Apis/Bachs/BachsStoreBillingProviderTest.php`, `Apis/Bachs/BachsStoreSubscriptionProviderTest.php` |
| Virtual accounts and withdrawals | `financial`, `stores` | Financial permissions, masked reads, explicit seller withdrawal and verified destinations. `Api/V1/Stores/StoreVirtualAccountTest.php`, `Api/V1/Stores/StoreWithdrawalTest.php` |
| Disputes, refunds and risk | `financial`, `fulfilment` | Buyer participation and privileged financial resolution. `Api/V1/Stores/CheckoutTest.php`, `Services/Payments/FinancialWorkflowTest.php`, `Api/V1/Administration/AdministrationReadTest.php` |
| Messaging and support | `communication` | Conversation participation, distinct delivery and read cursors, and support permissions. `Api/V1/Stores/ConversationMessagesTest.php`, `Api/V1/Stores/ConversationSupportTest.php` |
| Notifications and activity | `engagement` | Owned inbox and activity. `Api/V1/Users/UserActivityTest.php`, `Api/V1/Users/InboxNotificationEmailTest.php` |
| Administration | `administration` | Platform permissions independent of store roles. `Api/V1/Administration/AdministrationReadTest.php`, `Api/V1/Administration/PlatformAdministratorTest.php`, `Api/V1/Administration/PlatformRestrictionsTest.php` |

The [completion audit](pr21-completion-audit.md) records incomplete features and production dependencies. CI results are reported for the current PR head in GitHub. Passing tests do not establish live provider acceptance.
