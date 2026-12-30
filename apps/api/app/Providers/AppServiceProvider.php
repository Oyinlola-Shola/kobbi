<?php

declare(strict_types=1);

namespace App\Providers;

use App\Broadcasting\ConversationChannel;
use App\Interfaces\PlatformAdministratorRepositoryInterface;
use App\Repositories\EloquentPlatformAdministratorRepository;
use App\Interfaces\OrderRiskHoldRepositoryInterface;
use App\Repositories\EloquentOrderRiskHoldRepository;
use App\Interfaces\OrderRefundRepositoryInterface;
use App\Repositories\EloquentOrderRefundRepository;
use App\Interfaces\PaymentFeeRecoveryRepositoryInterface;
use App\Repositories\EloquentPaymentFeeRecoveryRepository;
use App\Interfaces\AdvertisingPlacementRepositoryInterface;
use App\Repositories\EloquentAdvertisingPlacementRepository;
use App\Interfaces\SettlementStatementRepositoryInterface;
use App\Repositories\EloquentSettlementStatementRepository;
use Illuminate\Support\Facades\Broadcast;

use App\Apis\Bachs\BachsConnectedAccountProvider;
use App\Apis\Bachs\BachsFundsTransferProvider;
use App\Apis\Bachs\BachsPaymentProvider;
use App\Apis\Bachs\BachsPayoutProvider;
use App\Apis\Bachs\BachsVirtualAccountProvider;
use App\Apis\CloudflareR2\CloudflareR2MediaStorage;
use App\Interfaces\AuthenticationDeviceRepositoryInterface;
use App\Interfaces\AccountCredentialRepositoryInterface;
use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\PasskeyRepositoryInterface;
use App\Interfaces\StoreRepositoryInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\MediaStorageInterface;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\CollectionRepositoryInterface;
use App\Interfaces\ProductRepositoryInterface;
use App\Interfaces\ProductVariantRepositoryInterface;
use App\Interfaces\ProductPublicationRepositoryInterface;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Interfaces\InventoryRepositoryInterface;
use App\Interfaces\StoreVerificationEvidenceRepositoryInterface;
use App\Interfaces\CatalogueTaxonomyRepositoryInterface;
use App\Interfaces\CatalogueSearchRepositoryInterface;
use App\Repositories\EloquentCatalogueSearchRepository;
use App\Interfaces\PublicCatalogueRepositoryInterface;
use App\Interfaces\DiscoveryCurationRepositoryInterface;
use App\Interfaces\DiscoveryPersonalizationRepositoryInterface;
use App\Interfaces\StoreConversationRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Interfaces\UserAddressRepositoryInterface;
use App\Interfaces\UserPreferenceRepositoryInterface;
use App\Interfaces\TransactionalMailInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Repositories\EloquentUserRepository;
use App\Repositories\EloquentUserAddressRepository;
use App\Repositories\EloquentUserPreferenceRepository;
use App\Repositories\EloquentStoreRepository;
use App\Repositories\EloquentStoreConnectedAccountRepository;
use App\Repositories\DatabaseAccountCredentialRepository;
use App\Repositories\LaravelTransactionalMail;
use App\Repositories\EloquentMediaFileRepository;
use App\Repositories\EloquentCollectionRepository;
use App\Repositories\EloquentProductRepository;
use App\Repositories\EloquentProductVariantRepository;
use App\Repositories\EloquentProductPublicationRepository;
use App\Repositories\EloquentPlatformAccessRepository;
use App\Repositories\EloquentInventoryRepository;
use App\Repositories\EloquentStoreVerificationEvidenceRepository;
use App\Repositories\EloquentCatalogueTaxonomyRepository;
use App\Repositories\EloquentPublicCatalogueRepository;
use App\Repositories\EloquentDiscoveryCurationRepository;
use App\Repositories\EloquentDiscoveryPersonalizationRepository;
use App\Repositories\EloquentStoreConversationRepository;
use App\Repositories\DatabaseAuthenticationSessionRepository;
use App\Repositories\DatabaseAuthenticatorRepository;
use App\Repositories\DatabasePasskeyRepository;
use App\Repositories\EloquentAuthenticationDeviceRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $bindings = [
        \App\Interfaces\PlatformBalanceProviderInterface::class => \App\Apis\Bachs\BachsPlatformBalanceProvider::class,
        \App\Interfaces\PlatformEscrowBalanceRepositoryInterface::class => \App\Repositories\EloquentPlatformEscrowBalanceRepository::class,
        \App\Interfaces\OrderDisputeRepositoryInterface::class => \App\Repositories\EloquentOrderDisputeRepository::class,
        \App\Interfaces\OrderFulfilmentRepositoryInterface::class => \App\Repositories\EloquentOrderFulfilmentRepository::class,
        \App\Interfaces\PaymentSettlementRepositoryInterface::class => \App\Repositories\EloquentPaymentSettlementRepository::class,
        \App\Interfaces\MarketplacePaymentRepositoryInterface::class => \App\Repositories\EloquentMarketplacePaymentRepository::class,
        \App\Interfaces\CheckoutRepositoryInterface::class => \App\Repositories\EloquentCheckoutRepository::class,
        \App\Interfaces\OrderRepositoryInterface::class => \App\Repositories\EloquentOrderRepository::class,
        \App\Interfaces\ShippingOptionRepositoryInterface::class => \App\Repositories\EloquentShippingOptionRepository::class,
        \App\Interfaces\StoreSellingEligibilityInterface::class => \App\Services\Stores\StoreSellingEligibility::class,
        \App\Interfaces\PlatformRestrictionRepositoryInterface::class => \App\Repositories\EloquentPlatformRestrictionRepository::class,
        \App\Interfaces\ConversationSupportRepositoryInterface::class => \App\Repositories\EloquentConversationSupportRepository::class,
        \App\Interfaces\UserActivityRepositoryInterface::class => \App\Repositories\EloquentUserActivityRepository::class,
        \App\Interfaces\AdministrationReadRepositoryInterface::class => \App\Repositories\EloquentAdministrationReadRepository::class,
        \App\Interfaces\EscrowTransferRepositoryInterface::class => \App\Repositories\EloquentEscrowTransferRepository::class,
        \App\Interfaces\WalletLedgerRepositoryInterface::class => \App\Repositories\EloquentWalletLedgerRepository::class,
        \App\Interfaces\InboxNotificationRepositoryInterface::class => \App\Repositories\EloquentInboxNotificationRepository::class,
        \App\Interfaces\ConversationMessageRepositoryInterface::class => \App\Repositories\EloquentConversationMessageRepository::class,
        \App\Interfaces\WithdrawalRepositoryInterface::class => \App\Repositories\EloquentWithdrawalRepository::class,
        \App\Interfaces\AdvertisingCampaignRepositoryInterface::class => \App\Repositories\EloquentAdvertisingCampaignRepository::class,
        \App\Interfaces\ProductReviewRepositoryInterface::class => \App\Repositories\EloquentProductReviewRepository::class,
        \App\Interfaces\ProductQuestionRepositoryInterface::class => \App\Repositories\EloquentProductQuestionRepository::class,
        \App\Interfaces\StockMovementRepositoryInterface::class => \App\Repositories\EloquentStockMovementRepository::class,
        \App\Interfaces\BuyerCartRepositoryInterface::class => \App\Repositories\EloquentBuyerCartRepository::class,
        \App\Interfaces\StoreAccessRepositoryInterface::class => \App\Repositories\EloquentStoreAccessRepository::class,
        \App\Interfaces\StoreManagementRepositoryInterface::class => \App\Repositories\EloquentStoreManagementRepository::class,
        AccountCredentialRepositoryInterface::class => DatabaseAccountCredentialRepository::class,
        TransactionalMailInterface::class => LaravelTransactionalMail::class,
        AuthenticationDeviceRepositoryInterface::class => EloquentAuthenticationDeviceRepository::class,
        AuthenticationSessionRepositoryInterface::class => DatabaseAuthenticationSessionRepository::class,
        AuthenticatorRepositoryInterface::class => DatabaseAuthenticatorRepository::class,
        PasskeyRepositoryInterface::class => DatabasePasskeyRepository::class,
        UserRepositoryInterface::class => EloquentUserRepository::class,
        UserAddressRepositoryInterface::class => EloquentUserAddressRepository::class,
        UserPreferenceRepositoryInterface::class => EloquentUserPreferenceRepository::class,
        \App\Interfaces\AdvertisingCheckoutRepositoryInterface::class => \App\Repositories\EloquentAdvertisingCheckoutRepository::class,
        \App\Interfaces\StoreSubscriptionRepositoryInterface::class => \App\Repositories\EloquentStoreSubscriptionRepository::class,
        \App\Interfaces\StoreSubscriptionProviderInterface::class => \App\Apis\Bachs\BachsStoreSubscriptionProvider::class,
        \App\Interfaces\StoreOpeningPaymentRepositoryInterface::class => \App\Repositories\EloquentStoreOpeningPaymentRepository::class,
        \App\Interfaces\StoreBillingProviderInterface::class => \App\Apis\Bachs\BachsStoreBillingProvider::class,
        StoreRepositoryInterface::class => EloquentStoreRepository::class,
        StoreConnectedAccountRepositoryInterface::class => EloquentStoreConnectedAccountRepository::class,
        PaymentProviderInterface::class => BachsPaymentProvider::class,
        VirtualAccountProviderInterface::class => BachsVirtualAccountProvider::class,
        ConnectedAccountProviderInterface::class => BachsConnectedAccountProvider::class,
        FundsTransferProviderInterface::class => BachsFundsTransferProvider::class,
        PayoutProviderInterface::class => BachsPayoutProvider::class,
        MediaStorageInterface::class => CloudflareR2MediaStorage::class,
        MediaFileRepositoryInterface::class => EloquentMediaFileRepository::class,
        CollectionRepositoryInterface::class => EloquentCollectionRepository::class,
        ProductRepositoryInterface::class => EloquentProductRepository::class,
        ProductVariantRepositoryInterface::class => EloquentProductVariantRepository::class,
        ProductPublicationRepositoryInterface::class => EloquentProductPublicationRepository::class,
        PlatformAccessRepositoryInterface::class => EloquentPlatformAccessRepository::class,
        InventoryRepositoryInterface::class => EloquentInventoryRepository::class,
        PlatformAdministratorRepositoryInterface::class => EloquentPlatformAdministratorRepository::class,
        OrderRiskHoldRepositoryInterface::class => EloquentOrderRiskHoldRepository::class,
        OrderRefundRepositoryInterface::class => EloquentOrderRefundRepository::class,
        PaymentFeeRecoveryRepositoryInterface::class => EloquentPaymentFeeRecoveryRepository::class,
        AdvertisingPlacementRepositoryInterface::class => EloquentAdvertisingPlacementRepository::class,
        SettlementStatementRepositoryInterface::class => EloquentSettlementStatementRepository::class,
        StoreVerificationEvidenceRepositoryInterface::class => EloquentStoreVerificationEvidenceRepository::class,
        CatalogueTaxonomyRepositoryInterface::class => EloquentCatalogueTaxonomyRepository::class,
        DiscoveryPersonalizationRepositoryInterface::class => EloquentDiscoveryPersonalizationRepository::class,
        DiscoveryCurationRepositoryInterface::class => EloquentDiscoveryCurationRepository::class,
        CatalogueSearchRepositoryInterface::class => EloquentCatalogueSearchRepository::class,
        PublicCatalogueRepositoryInterface::class => EloquentPublicCatalogueRepository::class,
        StoreConversationRepositoryInterface::class => EloquentStoreConversationRepository::class,
    ];

    public function boot(): void
    {
        Broadcast::channel('conversations.{conversationId}', ConversationChannel::class);
        $this->registerDomainMigrationDirectories();
        RateLimiter::for('advertising-events', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('payment-webhooks', fn (Request $request) => Limit::perMinute(\App\Constants\PaymentProviderConstants::WEBHOOK_REQUESTS_PER_MINUTE)->by($request->ip()));
        RateLimiter::for('authentication', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }

    private function registerDomainMigrationDirectories(): void
    {
        $domainMigrationDirectories = glob(database_path('migrations/*'), GLOB_ONLYDIR) ?: [];

        $this->loadMigrationsFrom($domainMigrationDirectories);
    }
}
