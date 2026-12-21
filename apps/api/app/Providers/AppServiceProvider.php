<?php

declare(strict_types=1);

namespace App\Providers;

use App\Apis\Bachs\BachsConnectedAccountProvider;
use App\Apis\Bachs\BachsFundsTransferProvider;
use App\Apis\Bachs\BachsPaymentProvider;
use App\Apis\Bachs\BachsPayoutProvider;
use App\Apis\Bachs\BachsVirtualAccountProvider;
use App\Apis\CloudflareR2\CloudflareR2MediaStorage;
use App\Interfaces\AccountCredentialRepositoryInterface;
use App\Interfaces\AuthenticationDeviceRepositoryInterface;
use App\Interfaces\AuthenticationSessionRepositoryInterface;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Interfaces\AdvertisingEventRepositoryInterface;
use App\Interfaces\PlatformAdministrationRepositoryInterface;
use App\Interfaces\WithdrawalRepositoryInterface;
use App\Interfaces\OrderRefundRepositoryInterface;
use App\Repositories\DatabaseOrderRefundRepository;
use App\Interfaces\StockReservationRepositoryInterface;
use App\Interfaces\RiskHoldRepositoryInterface;
use App\Interfaces\CartRepositoryInterface;
use App\Interfaces\CheckoutRepositoryInterface;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\EscrowRepositoryInterface;
use App\Interfaces\EscrowReleaseRepositoryInterface;
use App\Interfaces\DeliveryRepositoryInterface;
use App\Interfaces\InventoryRepositoryInterface;
use App\Interfaces\LedgerRepositoryInterface;
use App\Interfaces\MarketplaceIndexRepositoryInterface;
use App\Interfaces\MarketplaceProductRepositoryInterface;
use App\Interfaces\MarketplaceSuggestionRepositoryInterface;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Interfaces\MediaStorageInterface;
use App\Interfaces\NotificationRepositoryInterface;
use App\Interfaces\OrderDisputeRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\OrderReceiptRepositoryInterface;
use App\Interfaces\PasskeyRepositoryInterface;
use App\Interfaces\PaymentInitializationRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\PaymentReconciliationRepositoryInterface;
use App\Interfaces\PaymentWebhookRepositoryInterface;
use App\Interfaces\PaymentTransactionRepositoryInterface;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\ProductImageRepositoryInterface;
use App\Interfaces\ProductRepositoryInterface;
use App\Interfaces\ProductReviewRepositoryInterface;
use App\Interfaces\ShippingOptionRepositoryInterface;
use App\Interfaces\StoreCollectionRepositoryInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\StoreMemberInvitationRepositoryInterface;
use App\Interfaces\StoreMemberRepositoryInterface;
use App\Interfaces\StoreRepositoryInterface;
use App\Interfaces\StoreRoleRepositoryInterface;
use App\Interfaces\TransactionalMailInterface;
use App\Interfaces\UserAddressRepositoryInterface;
use App\Interfaces\UserPreferenceRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Interfaces\WishlistRepositoryInterface;
use App\Models\Store;
use App\Policies\StorePolicy;
use App\Repositories\DatabaseAccountCredentialRepository;
use App\Repositories\DatabaseAuthenticationSessionRepository;
use App\Repositories\DatabaseAuthenticatorRepository;
use App\Repositories\DatabaseAdvertisingCampaignRepository;
use App\Repositories\DatabaseAdvertisingEventRepository;
use App\Repositories\DatabasePlatformAdministrationRepository;
use App\Repositories\DatabaseWithdrawalRepository;
use App\Repositories\DatabaseStockReservationRepository;
use App\Repositories\DatabaseRiskHoldRepository;
use App\Repositories\DatabaseCartRepository;
use App\Repositories\DatabaseCheckoutRepository;
use App\Repositories\DatabaseEscrowRepository;
use App\Repositories\DatabaseEscrowReleaseRepository;
use App\Repositories\DatabaseDeliveryRepository;
use App\Repositories\DatabaseInventoryRepository;
use App\Repositories\DatabaseLedgerRepository;
use App\Repositories\DatabaseMarketplaceIndexRepository;
use App\Repositories\DatabaseMarketplaceProductRepository;
use App\Repositories\DatabaseMarketplaceSuggestionRepository;
use App\Repositories\DatabaseNotificationRepository;
use App\Repositories\DatabaseOrderDisputeRepository;
use App\Repositories\DatabaseOrderRepository;
use App\Repositories\DatabaseOrderReceiptRepository;
use App\Repositories\DatabasePaymentInitializationRepository;
use App\Repositories\DatabasePaymentTransactionRepository;
use App\Repositories\DatabasePaymentReconciliationRepository;
use App\Repositories\DatabasePaymentWebhookRepository;
use App\Repositories\DatabasePasskeyRepository;
use App\Repositories\DatabaseProductImageRepository;
use App\Repositories\DatabaseProductReviewRepository;
use App\Repositories\DatabaseShippingOptionRepository;
use App\Repositories\DatabaseStoreCollectionRepository;
use App\Repositories\DatabaseWishlistRepository;
use App\Repositories\EloquentAuthenticationDeviceRepository;
use App\Repositories\EloquentMediaFileRepository;
use App\Repositories\EloquentProductRepository;
use App\Repositories\EloquentStoreConnectedAccountRepository;
use App\Repositories\EloquentStoreMemberInvitationRepository;
use App\Repositories\EloquentStoreMemberRepository;
use App\Repositories\EloquentStoreRepository;
use App\Repositories\EloquentStoreRoleRepository;
use App\Repositories\EloquentUserAddressRepository;
use App\Repositories\EloquentUserPreferenceRepository;
use App\Repositories\EloquentUserRepository;
use App\Repositories\LaravelTransactionalMail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $bindings = [
        AccountCredentialRepositoryInterface::class => DatabaseAccountCredentialRepository::class,
        AdvertisingEventRepositoryInterface::class => DatabaseAdvertisingEventRepository::class,
        AdvertisingCampaignRepositoryInterface::class => DatabaseAdvertisingCampaignRepository::class,
        PlatformAdministrationRepositoryInterface::class => DatabasePlatformAdministrationRepository::class,
        OrderRefundRepositoryInterface::class => DatabaseOrderRefundRepository::class,
        WithdrawalRepositoryInterface::class => DatabaseWithdrawalRepository::class,
        StockReservationRepositoryInterface::class => DatabaseStockReservationRepository::class,
        RiskHoldRepositoryInterface::class => DatabaseRiskHoldRepository::class,
        CartRepositoryInterface::class => DatabaseCartRepository::class,
        CheckoutRepositoryInterface::class => DatabaseCheckoutRepository::class,
        OrderReceiptRepositoryInterface::class => DatabaseOrderReceiptRepository::class,
        OrderDisputeRepositoryInterface::class => DatabaseOrderDisputeRepository::class,
        OrderRepositoryInterface::class => DatabaseOrderRepository::class,
        TransactionalMailInterface::class => LaravelTransactionalMail::class,
        AuthenticationDeviceRepositoryInterface::class => EloquentAuthenticationDeviceRepository::class,
        AuthenticationSessionRepositoryInterface::class => DatabaseAuthenticationSessionRepository::class,
        AuthenticatorRepositoryInterface::class => DatabaseAuthenticatorRepository::class,
        PasskeyRepositoryInterface::class => DatabasePasskeyRepository::class,
        UserRepositoryInterface::class => EloquentUserRepository::class,
        NotificationRepositoryInterface::class => DatabaseNotificationRepository::class,
        WishlistRepositoryInterface::class => DatabaseWishlistRepository::class,
        UserAddressRepositoryInterface::class => EloquentUserAddressRepository::class,
        UserPreferenceRepositoryInterface::class => EloquentUserPreferenceRepository::class,
        StoreRepositoryInterface::class => EloquentStoreRepository::class,
        ShippingOptionRepositoryInterface::class => DatabaseShippingOptionRepository::class,
        StoreMemberInvitationRepositoryInterface::class => EloquentStoreMemberInvitationRepository::class,
        StoreMemberRepositoryInterface::class => EloquentStoreMemberRepository::class,
        StoreRoleRepositoryInterface::class => EloquentStoreRoleRepository::class,
        StoreConnectedAccountRepositoryInterface::class => EloquentStoreConnectedAccountRepository::class,
        PaymentInitializationRepositoryInterface::class => DatabasePaymentInitializationRepository::class,
        PaymentWebhookRepositoryInterface::class => DatabasePaymentWebhookRepository::class,
        PaymentReconciliationRepositoryInterface::class => DatabasePaymentReconciliationRepository::class,
        PaymentProviderInterface::class => BachsPaymentProvider::class,
        PaymentTransactionRepositoryInterface::class => DatabasePaymentTransactionRepository::class,
        VirtualAccountProviderInterface::class => BachsVirtualAccountProvider::class,
        ConnectedAccountProviderInterface::class => BachsConnectedAccountProvider::class,
        FundsTransferProviderInterface::class => BachsFundsTransferProvider::class,
        PayoutProviderInterface::class => BachsPayoutProvider::class,
        MediaStorageInterface::class => CloudflareR2MediaStorage::class,
        MediaFileRepositoryInterface::class => EloquentMediaFileRepository::class,
        ProductReviewRepositoryInterface::class => DatabaseProductReviewRepository::class,
        ProductRepositoryInterface::class => EloquentProductRepository::class,
        StoreCollectionRepositoryInterface::class => DatabaseStoreCollectionRepository::class,
        MarketplaceProductRepositoryInterface::class => DatabaseMarketplaceProductRepository::class,
        MarketplaceIndexRepositoryInterface::class => DatabaseMarketplaceIndexRepository::class,
        MarketplaceSuggestionRepositoryInterface::class => DatabaseMarketplaceSuggestionRepository::class,
        ProductImageRepositoryInterface::class => DatabaseProductImageRepository::class,
        LedgerRepositoryInterface::class => DatabaseLedgerRepository::class,
        EscrowReleaseRepositoryInterface::class => DatabaseEscrowReleaseRepository::class,
        EscrowRepositoryInterface::class => DatabaseEscrowRepository::class,
        DeliveryRepositoryInterface::class => DatabaseDeliveryRepository::class,
        InventoryRepositoryInterface::class => DatabaseInventoryRepository::class,
    ];

    public function boot(): void
    {
        $this->registerDomainMigrationDirectories();
        Gate::policy(Store::class, StorePolicy::class);
        Gate::define('platform-permission', \App\Services\Administration\Queries\VerifyPlatformPermissionQuery::class.'@verifyPlatformPermission');
        RateLimiter::for('advertising-events', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('payment-webhooks', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('authentication', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('authenticated-api', fn (Request $request) => Limit::perMinute(5)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }

    private function registerDomainMigrationDirectories(): void
    {
        $domainMigrationDirectories = glob(database_path('migrations/*'), GLOB_ONLYDIR) ?: [];

        $this->loadMigrationsFrom($domainMigrationDirectories);
    }
}
