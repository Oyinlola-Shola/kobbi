<?php

use App\Controllers\Api\V1\Authentication\AccountCredentialController;
use App\Controllers\Api\V1\Authentication\AuthenticationController;
use App\Controllers\Api\V1\Authentication\AuthenticatorController;
use App\Controllers\Api\V1\Authentication\DeviceController;
use App\Controllers\Api\V1\Authentication\PasskeyController;
use App\Controllers\Api\V1\Payments\PaymentWebhookController;
use App\Controllers\Api\V1\Administration\AdminAdvertisingController;
use App\Controllers\Api\V1\Administration\AdminProductReviewController;
use App\Controllers\Api\V1\Administration\AdminDisputeController;
use App\Controllers\Api\V1\Administration\RiskHoldController;
use App\Controllers\Api\V1\Marketplace\AdvertisingEventController;
use App\Controllers\Api\V1\Marketplace\SponsoredAdvertisingController;
use App\Controllers\Api\V1\Marketplace\MarketplaceProductController;
use App\Controllers\Api\V1\Marketplace\ProductReviewController;
use App\Controllers\Api\V1\Marketplace\MarketplaceDiscoveryController;
use App\Controllers\Api\V1\Marketplace\MarketplaceCollectionController;
use App\Controllers\Api\V1\Marketplace\MarketplaceStoreController;
use App\Controllers\Api\V1\Stores\SellerVerificationController;
use App\Controllers\Api\V1\Stores\StoreController;
use App\Controllers\Api\V1\Stores\StoreAppearanceController;
use App\Controllers\Api\V1\Stores\StoreMemberController;
use App\Controllers\Api\V1\Stores\StoreMediaController;
use App\Controllers\Api\V1\Stores\StoreRoleController;
use App\Controllers\Api\V1\Stores\StoreSettingsController;
use App\Controllers\Api\V1\Stores\StoreShippingOptionsController;
use App\Controllers\Api\V1\Stores\StoreProductController;
use App\Controllers\Api\V1\Stores\StoreOrderController;
use App\Controllers\Api\V1\Stores\StoreDeliveryController;
use App\Controllers\Api\V1\Users\BuyerTrackingController;
use App\Controllers\Api\V1\Users\OrderReceiptController;
use App\Controllers\Api\V1\Users\OrderDisputeController;
use App\Controllers\Api\V1\Users\OrderRefundController;
use App\Controllers\Api\V1\Stores\StoreOrderRefundController;
use App\Controllers\Api\V1\Stores\StoreWalletController;
use App\Controllers\Api\V1\Stores\StoreWithdrawalController;
use App\Controllers\Api\V1\Stores\StoreAdvertisingCampaignController;
use App\Controllers\Api\V1\Stores\StoreVirtualAccountController;
use App\Controllers\Api\V1\Stores\StoreCollectionController;
use App\Controllers\Api\V1\Stores\StoreInventoryController;
use App\Controllers\Api\V1\Users\AuthenticatedUserController;
use App\Controllers\Api\V1\Users\UserAddressController;
use App\Controllers\Api\V1\Users\UserPreferencesController;
use App\Controllers\Api\V1\Users\UserProfileController;
use App\Controllers\Api\V1\Users\UserNotificationController;
use App\Controllers\Api\V1\Users\UserWishlistController;
use App\Controllers\Api\V1\Users\UserCartController;
use App\Controllers\Api\V1\Users\CheckoutController;
use App\Controllers\Api\V1\Users\BuyerOrderController;
use App\Controllers\Api\V1\Users\PaymentStatusController;
use App\Controllers\Api\V1\Users\PaymentInitializationController;
use App\Middlewares\VerifyAuthenticationSession;
use App\Middlewares\VerifyTurnstile;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::middleware(EnsureFrontendRequestsAreStateful::class)->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/advertising/sponsored', [SponsoredAdvertisingController::class, 'index'])->middleware('throttle:advertising-events');
    Route::post('/advertising/events', [AdvertisingEventController::class, 'store'])->middleware('throttle:advertising-events');
    Route::post('/webhooks/payments/bachs', [PaymentWebhookController::class, 'store'])->middleware('throttle:payment-webhooks');
    Route::get('/deals', [MarketplaceProductController::class, 'deals']);
    Route::get('/discovery/deals', [MarketplaceProductController::class, 'deals']);
    Route::get('/products', [MarketplaceProductController::class, 'index']);
    Route::get('/discovery/home', [MarketplaceDiscoveryController::class, 'home']);
    Route::get('/discovery/index', [MarketplaceDiscoveryController::class, 'index']);
    Route::get('/discovery/feed', [MarketplaceDiscoveryController::class, 'feed']);
    Route::get('/categories', [MarketplaceDiscoveryController::class, 'categories']);
    Route::get('/collections', [MarketplaceCollectionController::class, 'index']);
    Route::get('/stores/{marketplaceSlug}/collections/{collectionSlug}', [MarketplaceCollectionController::class, 'show']);
    Route::get('/discovery/categories', [MarketplaceDiscoveryController::class, 'categories']);
    Route::get('/discovery/categories/{categorySlug}', [MarketplaceDiscoveryController::class, 'category']);
    Route::get('/search', [MarketplaceProductController::class, 'search']);
    Route::get('/search/suggestions', [MarketplaceDiscoveryController::class, 'suggestions']);
    Route::get('/products/{product}/reviews', [ProductReviewController::class, 'index'])->whereUuid('product');
    Route::get('/products/{product}', [MarketplaceProductController::class, 'show'])->whereUuid('product');
    Route::get('/stores', [MarketplaceStoreController::class, 'index']);
    Route::get('/stores/{marketplaceSlug}', [MarketplaceStoreController::class, 'show']);
    Route::middleware('throttle:authentication')->group(function (): void {
        Route::post('/auth/passkeys/login/{mode}/options', [PasskeyController::class, 'startLogin'])
            ->whereIn('mode', ['session', 'token']);
        Route::post('/auth/password/reset/request', [AccountCredentialController::class, 'requestReset']);
        Route::post('/auth/password/reset', [AccountCredentialController::class, 'reset']);
    });
    Route::middleware(['throttle:authentication', VerifyTurnstile::class])->group(function (): void {
        Route::post('/auth/passkeys/login/{mode}', [PasskeyController::class, 'finishLogin'])
            ->whereIn('mode', ['session', 'token']);
        Route::post('/auth/register', [AuthenticationController::class, 'register']);
        Route::post('/auth/login', [AuthenticationController::class, 'login']);
        Route::post('/auth/token', [AuthenticationController::class, 'createToken']);
    });

    Route::middleware(['auth:sanctum', VerifyAuthenticationSession::class, 'throttle:authenticated-api'])->group(function (): void {
        Route::post('/auth/logout', [AuthenticationController::class, 'logout']);
        Route::get('/auth/devices', [DeviceController::class, 'index']);
        Route::get('/auth/passkeys', [PasskeyController::class, 'index']);
        Route::delete('/auth/devices/{type}/{id}', [DeviceController::class, 'destroy'])
            ->whereIn('type', ['sessions', 'tokens']);
        Route::middleware('throttle:authentication')->group(function (): void {
            Route::post('/auth/passkeys/registration/options', [PasskeyController::class, 'startRegistration']);
            Route::post('/auth/passkeys/registration', [PasskeyController::class, 'finishRegistration']);
            Route::delete('/auth/passkeys/{id}', [PasskeyController::class, 'destroy'])->whereUuid('id');
            Route::post('/auth/email/verification/request', [AccountCredentialController::class, 'sendVerification']);
            Route::post('/auth/email/verification', [AccountCredentialController::class, 'verify']);
            Route::post('/auth/password/change', [AccountCredentialController::class, 'change']);
            Route::post('/auth/authenticator/setup', [AuthenticatorController::class, 'begin']);
            Route::post('/auth/authenticator/confirm', [AuthenticatorController::class, 'confirm']);
            Route::delete('/auth/authenticator', [AuthenticatorController::class, 'destroy']);
        });
        Route::get('/users/me', [AuthenticatedUserController::class, 'showAuthenticatedUser'])
            ->name('users.me');
        Route::patch('/users/me', [UserProfileController::class, 'update']);
        Route::get('/users/me/addresses', [UserAddressController::class, 'index']);
        Route::post('/users/me/addresses', [UserAddressController::class, 'store']);
        Route::patch('/users/me/addresses/{addressId}', [UserAddressController::class, 'update'])->whereUuid('addressId');
        Route::delete('/users/me/addresses/{addressId}', [UserAddressController::class, 'destroy'])->whereUuid('addressId');
        Route::get('/users/me/preferences', [UserPreferencesController::class, 'show']);
        Route::get('/notifications', [UserNotificationController::class, 'index']);
        Route::patch('/notifications/{notification}', [UserNotificationController::class, 'update'])->whereUuid('notification');
        Route::get('/users/me/wishlist', [UserWishlistController::class, 'index']);
        Route::get('/carts', [UserCartController::class, 'index']);
        Route::post('/checkout', [CheckoutController::class, 'store']);
        Route::post('/products/{product}/reviews', [ProductReviewController::class, 'store'])->whereUuid('product');
        Route::post('/payments', [PaymentInitializationController::class, 'store']);
        Route::get('/payments/{payment}', [PaymentStatusController::class, 'show'])->whereUuid('payment');
        Route::post('/administration/stores/{store}/risk-holds', [RiskHoldController::class, 'store'])->whereUuid('store');
        Route::post('/administration/stores/{store}/risk-holds/{hold}/clear', [RiskHoldController::class, 'clear'])->whereUuid('store')->whereUuid('hold');
        Route::post('/administration/advertising/campaigns/{campaign}/moderation', [AdminAdvertisingController::class, 'moderate'])->whereUuid('campaign');
        Route::patch('/administration/reviews/{review}', [AdminProductReviewController::class, 'update'])->whereUuid('review');
        Route::post('/administration/disputes/{dispute}/refund', [AdminDisputeController::class, 'refund'])->whereUuid('dispute');
        Route::post('/administration/disputes/{dispute}/dismiss', [AdminDisputeController::class, 'dismiss'])->whereUuid('dispute');
        Route::get('/administration/disputes', [AdminDisputeController::class, 'index']);
        Route::get('/administration/disputes/{dispute}', [AdminDisputeController::class, 'show'])->whereUuid('dispute');
        Route::get('/stores/{store}/advertising/campaigns', [StoreAdvertisingCampaignController::class, 'index'])->whereUuid('store');
        Route::put('/stores/{store}/advertising/campaigns/{campaign}', [StoreAdvertisingCampaignController::class, 'update'])->whereUuid('store')->whereUuid('campaign');
        Route::post('/stores/{store}/advertising/campaigns/{campaign}/fund', [StoreAdvertisingCampaignController::class, 'fund'])->whereUuid('store')->whereUuid('campaign');
        Route::post('/stores/{store}/advertising/campaigns', [StoreAdvertisingCampaignController::class, 'store'])->whereUuid('store');
        Route::get('/stores/{store}/virtual-accounts', [StoreVirtualAccountController::class, 'show'])->whereUuid('store');
        Route::post('/stores/{store}/virtual-accounts', [StoreVirtualAccountController::class, 'store'])->whereUuid('store');
        Route::get('/stores/{store}/withdrawals', [StoreWithdrawalController::class, 'index'])->whereUuid('store');
        Route::post('/stores/{store}/withdrawals', [StoreWithdrawalController::class, 'store'])->whereUuid('store');
        Route::get('/stores/{store}/wallet', [StoreWalletController::class, 'show'])->whereUuid('store');
        Route::get('/stores/{store}/wallet/history', [StoreWalletController::class, 'history'])->whereUuid('store');
        Route::get('/stores/{store}/deliveries', [StoreDeliveryController::class, 'index'])->whereUuid('store');
        Route::post('/stores/{store}/deliveries/{delivery}/delivered', [StoreDeliveryController::class, 'delivered'])->whereUuid('store')->whereUuid('delivery');
        Route::post('/stores/{store}/deliveries', [StoreDeliveryController::class, 'store'])->whereUuid('store');
        Route::get('/orders/{order}/refunds', [OrderRefundController::class, 'index'])->whereUuid('order');
        Route::get('/stores/{store}/orders/{order}/refunds', [StoreOrderRefundController::class, 'index'])->whereUuid('store')->whereUuid('order');
        Route::get('/orders/{order}/disputes', [OrderDisputeController::class, 'index'])->whereUuid('order');
        Route::post('/orders/{order}/disputes', [OrderDisputeController::class, 'store'])->whereUuid('order');
        Route::post('/orders/{order}/disputes/{dispute}/evidence', [OrderDisputeController::class, 'evidence'])->whereUuid('order')->whereUuid('dispute');
        Route::get('/orders/{order}/receipt-confirmation', [OrderReceiptController::class, 'show'])->whereUuid('order');
        Route::post('/orders/{order}/receipt-confirmation', [OrderReceiptController::class, 'store'])->whereUuid('order');
        Route::get('/orders/{order}/tracking', [BuyerTrackingController::class, 'show'])->whereUuid('order');
        Route::get('/orders', [BuyerOrderController::class, 'index']);
        Route::get('/stores/{store}/orders', [StoreOrderController::class, 'index'])->whereUuid('store');
        Route::get('/stores/{store}/orders/{order}', [StoreOrderController::class, 'show'])->whereUuid('store')->whereUuid('order');
        Route::get('/orders/{order}', [BuyerOrderController::class, 'show'])->whereUuid('order');
        Route::post('/orders/{order}/cancellation', [BuyerOrderController::class, 'cancel'])->whereUuid('order');
        Route::post('/carts/{store}/items', [UserCartController::class, 'store'])->whereUuid('store');
        Route::put('/carts/{store}/items/{variant}', [UserCartController::class, 'set'])->whereUuid('store')->whereUuid('variant');
        Route::delete('/carts/{store}/items/{variant}', [UserCartController::class, 'destroy'])->whereUuid('store')->whereUuid('variant');
        Route::put('/users/me/wishlist/{product}', [UserWishlistController::class, 'store'])->whereUuid('product');
        Route::delete('/users/me/wishlist/{product}', [UserWishlistController::class, 'destroy'])->whereUuid('product');
        Route::patch('/users/me/preferences', [UserPreferencesController::class, 'update']);
        Route::get('/users/me/stores', [StoreController::class, 'index']);
        Route::post('/stores', [StoreController::class, 'store']);
        Route::bind('storeSlug', static fn (string $value) => \App\Models\Store::query()->where('slug', $value)->firstOrFail());
        Route::get('/seller/stores/{storeSlug}/appearance', [StoreAppearanceController::class, 'show']);
        Route::put('/seller/stores/{storeSlug}/appearance', [StoreAppearanceController::class, 'update']);
        Route::get('/stores/{store}/settings', [StoreSettingsController::class, 'show'])->whereUuid('store');
        Route::get('/stores/{store}/shipping-options', [StoreShippingOptionsController::class, 'index'])->whereUuid('store');
        Route::put('/stores/{store}/shipping-options', [StoreShippingOptionsController::class, 'update'])->whereUuid('store');
        Route::patch('/stores/{store}/settings', [StoreSettingsController::class, 'update'])->whereUuid('store');
        Route::get('/stores/{store}/members', [StoreMemberController::class, 'index'])->whereUuid('store');
        Route::get('/stores/{store}/roles', [StoreRoleController::class, 'index'])->whereUuid('store');
        Route::post('/stores/{store}/roles', [StoreRoleController::class, 'store'])->whereUuid('store');
        Route::patch('/stores/{store}/roles/{role}', [StoreRoleController::class, 'update'])
            ->whereUuid('store')->where('role', '[a-zA-Z0-9_-]{2,32}');
        Route::delete('/stores/{store}/roles/{role}', [StoreRoleController::class, 'destroy'])
            ->whereUuid('store')->where('role', '[a-zA-Z0-9_-]{2,32}');
        Route::post('/stores/{store}/members', [StoreMemberController::class, 'invite'])->whereUuid('store');
        Route::post('/stores/{store}/members/invitations/accept', [StoreMemberController::class, 'acceptInvitation'])
            ->whereUuid('store');
        Route::patch('/stores/{store}/members/{member}', [StoreMemberController::class, 'updateRole'])
            ->whereUuid('store')->whereUuid('member');
        Route::delete('/stores/{store}/members/{member}', [StoreMemberController::class, 'destroy'])
            ->whereUuid('store')->whereUuid('member');
        Route::post('/stores/{store}/media/uploads', [StoreMediaController::class, 'store'])->whereUuid('store');
        Route::post('/stores/{store}/media/uploads/{mediaFile}/completion', [StoreMediaController::class, 'complete'])
            ->whereUuid('store')->whereUuid('mediaFile');
        Route::get('/stores/{store}/products', [StoreProductController::class, 'index'])->whereUuid('store');
        Route::get('/stores/{store}/collections', [StoreCollectionController::class, 'index'])->whereUuid('store');
        Route::post('/stores/{store}/collections', [StoreCollectionController::class, 'store'])->whereUuid('store');
        Route::patch('/stores/{store}/collections/{collection}', [StoreCollectionController::class, 'update'])
            ->whereUuid('store')->whereUuid('collection');
        Route::delete('/stores/{store}/collections/{collection}', [StoreCollectionController::class, 'destroy'])
            ->whereUuid('store')->whereUuid('collection');
        Route::post('/stores/{store}/products', [StoreProductController::class, 'store'])->whereUuid('store');
        Route::get('/stores/{store}/products/{product}', [StoreProductController::class, 'show'])->whereUuid('store')->whereUuid('product');
        Route::get('/stores/{store}/products/{product}/variants', [StoreProductController::class, 'variants'])
            ->whereUuid('store')->whereUuid('product');
        Route::post('/stores/{store}/products/{product}/variants', [StoreProductController::class, 'createVariant'])
            ->whereUuid('store')->whereUuid('product');
        Route::patch('/stores/{store}/products/{product}/variants/{variant}', [StoreProductController::class, 'updateVariant'])
            ->whereUuid('store')->whereUuid('product')->whereUuid('variant');
        Route::delete('/stores/{store}/products/{product}/variants/{variant}', [StoreProductController::class, 'destroyVariant'])
            ->whereUuid('store')->whereUuid('product')->whereUuid('variant');
        Route::patch('/stores/{store}/products/{product}', [StoreProductController::class, 'update'])
            ->whereUuid('store')->whereUuid('product');
        Route::put('/stores/{store}/products/{product}/images', [StoreProductController::class, 'images'])
            ->whereUuid('store')->whereUuid('product');
        Route::put('/stores/{store}/products/{product}/categories', [StoreProductController::class, 'categories'])
            ->whereUuid('store')->whereUuid('product');
        Route::post('/stores/{store}/products/{product}/publication', [StoreProductController::class, 'publication'])
            ->whereUuid('store')->whereUuid('product');
        Route::delete('/stores/{store}/products/{product}', [StoreProductController::class, 'destroy'])
            ->whereUuid('store')->whereUuid('product');
        Route::get('/stores/{store}/inventory', [StoreInventoryController::class, 'index'])->whereUuid('store');
        Route::get('/stores/{store}/stock-movements', [StoreInventoryController::class, 'movements'])->whereUuid('store');
        Route::post('/stores/{store}/inventory/{variant}/adjustments', [StoreInventoryController::class, 'adjust'])
            ->whereUuid('store')->whereUuid('variant');
        Route::get('/stores/{storeId}/verification', [SellerVerificationController::class, 'show'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/onboarding-links', [SellerVerificationController::class, 'store'])->whereUuid('storeId');
    });
    Route::get('/stores/{marketplaceSlug}/products/{productSlug}', [MarketplaceProductController::class, 'storeProduct']);
    Route::get('/stores/{marketplaceSlug}/products', [MarketplaceProductController::class, 'storeProducts']);
});
