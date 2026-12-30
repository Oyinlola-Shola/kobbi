<?php

use App\Controllers\Api\V1\Authentication\AuthenticationController;
use App\Controllers\Api\V1\Authentication\AccountCredentialController;
use App\Controllers\Api\V1\Authentication\DeviceController;
use App\Controllers\Api\V1\Authentication\AuthenticatorController;
use App\Controllers\Api\V1\Authentication\PasskeyController;
use App\Controllers\Api\V1\Catalogue\CatalogueTaxonomyController;
use App\Controllers\Api\V1\Catalogue\AdvertisingEventController;
use App\Controllers\Api\V1\Catalogue\DiscoveryController;
use App\Controllers\Api\V1\Catalogue\DiscoveryFeedController;
use App\Controllers\Api\V1\Catalogue\SearchController;
use App\Controllers\Api\V1\Catalogue\SearchResultsController;
use App\Controllers\Api\V1\Catalogue\ProductComparisonController;
use App\Controllers\Api\V1\Catalogue\ProductQuestionController;
use App\Controllers\Api\V1\Catalogue\ProductReviewController;
use App\Controllers\Api\V1\Users\AuthenticatedUserController;
use App\Controllers\Api\V1\Users\InboxNotificationController;
use App\Controllers\Api\V1\Users\UserActivityController;
use App\Controllers\Api\V1\Users\UserAddressController;
use App\Controllers\Api\V1\Users\UserProfileController;
use App\Controllers\Api\V1\Users\UserPreferencesController;
use App\Controllers\Api\V1\Stores\StoreController;
use App\Controllers\Api\V1\Stores\StoreManagementController;
use App\Controllers\Api\V1\Stores\StoreCanSellController;
use App\Controllers\Api\V1\Stores\StoreWalletController;
use App\Controllers\Api\V1\Stores\StoreConversationController;
use App\Controllers\Api\V1\Stores\ConversationMessageController;
use App\Controllers\Api\V1\Stores\ConversationBroadcastController;
use App\Controllers\Api\V1\Stores\ConversationDirectoryController;
use App\Controllers\Api\V1\Stores\StoreProductController;
use App\Controllers\Api\V1\Stores\StoreInventoryController;
use App\Controllers\Api\V1\Stores\StoreProductVariantController;
use App\Controllers\Api\V1\Stores\StoreCollectionController;
use App\Controllers\Api\V1\Stores\StoreMediaController;
use App\Controllers\Api\V1\Stores\SellerVerificationController;
use App\Controllers\Api\V1\Stores\StoreVerificationEvidenceController;
use App\Controllers\Api\V1\Administration\StoreVerificationReviewController;
use App\Controllers\Api\V1\Administration\PlatformPermissionController;
use App\Controllers\Api\V1\Administration\AdministrationReadController;
use App\Controllers\Api\V1\Administration\PlatformRestrictionController;
use App\Controllers\Api\V1\Administration\ModerationReportController;
use App\Controllers\Api\V1\Administration\SupportController;
use App\Controllers\Api\V1\Stores\ConversationSupportController;
use App\Controllers\Api\V1\Stores\PaymentWebhookController;
use App\Controllers\Api\V1\Administration\ProductQuestionModerationController;
use App\Controllers\Api\V1\Administration\CatalogueTaxonomyController as AdministrationCatalogueTaxonomyController;
use App\Controllers\Api\V1\Media\MediaUploadController;
use App\Controllers\Api\V1\Stores\PublicStoreProductController;
use App\Controllers\Api\V1\Stores\PublicStoreProfileController;
use App\Controllers\Api\V1\Stores\StoreCartController;
use App\Controllers\Api\V1\Stores\BuyerCartController;
use App\Middlewares\StrictAuthenticatedRateLimit;
use App\Middlewares\VerifyTurnstile;
use App\Middlewares\VerifyAuthenticationSession;
use App\Middlewares\VerifyUserNotRestricted;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::middleware(EnsureFrontendRequestsAreStateful::class)->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/advertising/events', [AdvertisingEventController::class, 'store'])->middleware('throttle:advertising-events');
    Route::post('/carts', [StoreCartController::class, 'store']);
    Route::get('/discovery/feed', [DiscoveryFeedController::class, 'index']);
    Route::get('/discovery/home', [DiscoveryController::class, 'home']);
    Route::get('/discovery/categories', [CatalogueTaxonomyController::class, 'discoveryCategories']);
    Route::get('/discovery/categories/{categorySlug}', [DiscoveryController::class, 'category']);
    Route::get('/discovery/index', [DiscoveryController::class, 'index']);
    Route::get('/discovery/deals', [DiscoveryController::class, 'deals']);
    Route::get('/search/results', [SearchResultsController::class, 'index']);
    Route::get('/products/{productId}/reviews', [ProductReviewController::class, 'index'])->whereUuid('productId');
    Route::get('/products/{productId}/questions', [ProductQuestionController::class, 'index'])->whereUuid('productId');
    Route::get('/products/compare', [ProductComparisonController::class, 'index']);
    Route::get('/search/suggestions', [SearchController::class, 'suggestions']);
    Route::get('/catalogue/categories', [CatalogueTaxonomyController::class, 'categories']);
    Route::get('/catalogue/brands', [CatalogueTaxonomyController::class, 'brands']);
    Route::get('/catalogue/attributes', [CatalogueTaxonomyController::class, 'attributes']);
    Route::post('/webhooks/payments/bachs', [PaymentWebhookController::class, 'store'])->middleware('throttle:payment-webhooks');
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

    Route::middleware(['auth:sanctum', VerifyAuthenticationSession::class, VerifyUserNotRestricted::class, StrictAuthenticatedRateLimit::class])->group(function (): void {
        Route::post('/products/{productId}/reviews', [ProductReviewController::class, 'store'])->whereUuid('productId');
        Route::patch('/products/{productId}/reviews/{reviewId}', [ProductReviewController::class, 'update'])->whereUuid('productId')->whereUuid('reviewId');
        Route::post('/products/{productId}/questions', [ProductQuestionController::class, 'ask'])->whereUuid('productId');
        Route::post('/products/{productId}/questions/{questionId}/answers', [ProductQuestionController::class, 'answerForProduct'])
            ->whereUuid('productId')->whereUuid('questionId');
        Route::get('/administration/product-questions', [ProductQuestionModerationController::class, 'index']);
        Route::post('/administration/product-questions/{questionId}/moderation', [ProductQuestionModerationController::class, 'decide'])->whereUuid('questionId');
        Route::post('/stores/{storeId}/products/{productId}/questions/{questionId}/answer', [ProductQuestionController::class, 'answer'])
            ->whereUuid('storeId')->whereUuid('productId')->whereUuid('questionId');
        Route::post('/broadcasting/auth', [ConversationBroadcastController::class, 'authorize']);
        Route::post('/conversations/{conversationId}/reports', [ConversationSupportController::class, 'report'])->whereUuid('conversationId');
        Route::post('/conversations/{conversationId}/block', [ConversationSupportController::class, 'block'])->whereUuid('conversationId');
        Route::get('/administration/moderation/reports', [ModerationReportController::class, 'index']);
        Route::post('/administration/moderation/reports/{reportId}/decision', [ModerationReportController::class, 'decide'])->whereUuid('reportId');
        Route::get('/administration/support', [SupportController::class, 'index']);
        Route::put('/administration/support/{conversationId}/assignment', [SupportController::class, 'assign'])->whereUuid('conversationId');
        Route::post('/administration/support/{conversationId}/escalation', [SupportController::class, 'escalate'])->whereUuid('conversationId');
        Route::put('/administration/support/{conversationId}/status', [SupportController::class, 'status'])->whereUuid('conversationId');
        Route::post('/administration/support/{conversationId}/notes', [SupportController::class, 'note'])->whereUuid('conversationId');
        Route::get('/conversations', [ConversationDirectoryController::class, 'index']);
        Route::get('/conversations/{conversationId}', [ConversationDirectoryController::class, 'show'])->whereUuid('conversationId');
        Route::get('/stores/{storeId}/conversations', [ConversationDirectoryController::class, 'storeIndex'])->whereUuid('storeId');
        Route::get('/conversations/{conversationId}/messages', [ConversationMessageController::class, 'index'])->whereUuid('conversationId');
        Route::post('/conversations/{conversationId}/messages', [ConversationMessageController::class, 'store'])->whereUuid('conversationId');
        Route::put('/conversations/{conversationId}/delivery-cursor', [ConversationMessageController::class, 'deliveryCursor'])->whereUuid('conversationId');
        Route::put('/conversations/{conversationId}/read-cursor', [ConversationMessageController::class, 'readCursor'])->whereUuid('conversationId');
        Route::put('/conversations/{conversationId}/read/{messageId}', [ConversationMessageController::class, 'read'])->whereUuid('conversationId')->whereUuid('messageId');
        Route::get('/notifications', [InboxNotificationController::class, 'index']);
        Route::patch('/notifications/{notificationId}', [InboxNotificationController::class, 'read'])->whereUuid('notificationId');
        require __DIR__.'/marketplace-commerce.php';
        Route::get('/carts', [BuyerCartController::class, 'index']);
        Route::get('/carts/{storeId}', [BuyerCartController::class, 'show'])->whereUuid('storeId');
        Route::post('/carts/{storeId}/items', [BuyerCartController::class, 'setItem'])->whereUuid('storeId');
        Route::patch('/carts/{storeId}/items/{itemId}', [BuyerCartController::class, 'updateItem'])->whereUuid('storeId')->whereUuid('itemId');
        Route::delete('/carts/{storeId}', [BuyerCartController::class, 'destroy'])->whereUuid('storeId');
        Route::delete('/carts/{storeId}/items/{itemId}', [BuyerCartController::class, 'removeItem'])->whereUuid('storeId')->whereUuid('itemId');
        Route::put('/discovery/personalization', [DiscoveryFeedController::class, 'updateOptIn']);
        Route::put('/discovery/follows/{storeSlug}', [DiscoveryFeedController::class, 'follow']);
        Route::delete('/discovery/follows/{storeSlug}', [DiscoveryFeedController::class, 'unfollow']);
        Route::post('/discovery/search-activity', [DiscoveryFeedController::class, 'recordSearch']);
        Route::post('/stores/{storeSlug}/conversations', [StoreConversationController::class, 'store']);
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
        Route::get('/users/me/activity', [UserActivityController::class, 'index']);
        Route::get('/users/me', [AuthenticatedUserController::class, 'showAuthenticatedUser'])
            ->name('users.me');
        Route::patch('/users/me', [UserProfileController::class, 'update']);
        Route::get('/users/me/addresses', [UserAddressController::class, 'index']);
        Route::post('/users/me/addresses', [UserAddressController::class, 'store']);
        Route::patch('/users/me/addresses/{addressId}', [UserAddressController::class, 'update'])->whereUuid('addressId');
        Route::delete('/users/me/addresses/{addressId}', [UserAddressController::class, 'destroy'])->whereUuid('addressId');
        Route::get('/users/me/preferences', [UserPreferencesController::class, 'show']);
        Route::patch('/users/me/preferences', [UserPreferencesController::class, 'update']);
        Route::get('/users/me/stores', [StoreController::class, 'index']);
        Route::post('/stores', [StoreController::class, 'store']);
        Route::get('/stores/{storeId}/wallet', [StoreWalletController::class, 'show'])->whereUuid('storeId');
        Route::get('/stores/{storeId}/wallet/transactions', [StoreWalletController::class, 'transactions'])->whereUuid('storeId');
        Route::get('/stores/{storeId}/can-sell', [StoreCanSellController::class, 'show'])->whereUuid('storeId');
        Route::get('/stores/{storeId}/settings', [StoreManagementController::class, 'settings'])->whereUuid('storeId');
        Route::patch('/stores/{storeId}/settings', [StoreManagementController::class, 'updateSettings'])->whereUuid('storeId');
        Route::get('/stores/{storeId}/roles', [StoreManagementController::class, 'roles'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/roles', [StoreManagementController::class, 'createRole'])->whereUuid('storeId');
        Route::patch('/stores/{storeId}/roles/{roleId}', [StoreManagementController::class, 'updateRole'])->whereUuid('storeId')->whereUuid('roleId');
        Route::delete('/stores/{storeId}/roles/{roleId}', [StoreManagementController::class, 'deleteRole'])->whereUuid('storeId')->whereUuid('roleId');
        Route::get('/stores/{storeId}/members', [StoreManagementController::class, 'members'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/members', [StoreManagementController::class, 'invite'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/members/invitations/accept', [StoreManagementController::class, 'acceptForStore'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/members/invitations', [StoreManagementController::class, 'invite'])->whereUuid('storeId');
        Route::post('/store-invitations/accept', [StoreManagementController::class, 'accept']);
        Route::patch('/stores/{storeId}/members/{memberId}', [StoreManagementController::class, 'change'])->whereUuid('storeId')->whereUuid('memberId');
        Route::delete('/stores/{storeId}/members/{memberId}', [StoreManagementController::class, 'remove'])->whereUuid('storeId')->whereUuid('memberId');
        Route::get('/stores/{storeId}/products/drafts', [StoreProductController::class, 'index'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/products/drafts', [StoreProductController::class, 'store'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/products/drafts/{productId}/variants', [StoreProductVariantController::class, 'store'])
            ->whereUuid('storeId')->whereUuid('productId');
        Route::patch('/stores/{storeId}/products/drafts/{productId}/variants/{variantId}', [StoreProductVariantController::class, 'update'])
            ->whereUuid('storeId')->whereUuid('productId')->whereUuid('variantId');
        Route::delete('/stores/{storeId}/products/drafts/{productId}/variants/{variantId}', [StoreProductVariantController::class, 'destroy'])
            ->whereUuid('storeId')->whereUuid('productId')->whereUuid('variantId');
        Route::get('/stores/{storeId}/collections', [StoreCollectionController::class, 'index'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/collections', [StoreCollectionController::class, 'store'])->whereUuid('storeId');
        Route::patch('/stores/{storeId}/collections/{collectionId}', [StoreCollectionController::class, 'update'])
            ->whereUuid('storeId')->whereUuid('collectionId');
        Route::post('/stores/{storeId}/collections/{collectionId}/publish', [StoreCollectionController::class, 'publish'])
            ->whereUuid('storeId')->whereUuid('collectionId');
        Route::post('/stores/{storeId}/collections/{collectionId}/unpublish', [StoreCollectionController::class, 'unpublish'])
            ->whereUuid('storeId')->whereUuid('collectionId');
        Route::delete('/stores/{storeId}/media/{mediaFileId}', [StoreMediaController::class, 'destroy'])
            ->whereUuid('storeId')->whereUuid('mediaFileId');
        Route::patch('/stores/{storeId}/products/drafts/{productId}', [StoreProductController::class, 'update'])
            ->whereUuid('storeId')->whereUuid('productId');
        Route::post('/stores/{storeId}/products/{productId}/publish', [StoreProductController::class, 'publish'])
            ->whereUuid('storeId')->whereUuid('productId');
        Route::post('/stores/{storeId}/products/{productId}/unpublish', [StoreProductController::class, 'unpublish'])
            ->whereUuid('storeId')->whereUuid('productId');
        Route::delete('/stores/{storeId}/products/{productId}', [StoreProductController::class, 'archive'])
            ->whereUuid('storeId')->whereUuid('productId');
        Route::post('/stores/{storeId}/variants/{variantId}/inventory/adjustments', [StoreInventoryController::class, 'adjust'])
            ->whereUuid('storeId')->whereUuid('variantId');
        Route::get('/stores/{storeId}/stock-movements', [StoreInventoryController::class, 'movements'])->whereUuid('storeId');
        Route::get('/stores/{storeId}/inventory/{variantId}/movements', [StoreInventoryController::class, 'movements'])->whereUuid('storeId')->whereUuid('variantId');
        Route::get('/stores/{storeId}/inventory/movements', [StoreInventoryController::class, 'movements'])->whereUuid('storeId');
        Route::get('/stores/{storeId}/inventory', [StoreInventoryController::class, 'index'])->whereUuid('storeId');
        Route::get('/stores/{storeId}/verification', [SellerVerificationController::class, 'show'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/onboarding-links', [SellerVerificationController::class, 'store'])->whereUuid('storeId');
        Route::get('/stores/{storeId}/verification/evidence', [StoreVerificationEvidenceController::class, 'show'])->whereUuid('storeId');
        Route::post('/stores/{storeId}/verification/evidence', [StoreVerificationEvidenceController::class, 'store'])->whereUuid('storeId');
        Route::delete('/stores/{storeId}/verification/evidence/{mediaFileId}', [StoreVerificationEvidenceController::class, 'destroy'])
            ->whereUuid('storeId')->whereUuid('mediaFileId');
    Route::middleware('throttle:authentication')->group(function (): void {
            Route::post('/administration/users/{userId}/restrictions', [PlatformRestrictionController::class, 'user'])->whereUuid('userId');
            Route::post('/administration/stores/{storeId}/restrictions', [PlatformRestrictionController::class, 'store'])->whereUuid('storeId');
        });
        Route::get('/administration/access', [AdministrationReadController::class, 'access']);
        Route::get('/administration/dashboard', [AdministrationReadController::class, 'dashboard']);
        Route::get('/administration/users', [AdministrationReadController::class, 'users']);
        Route::get('/administration/users/{userId}', [AdministrationReadController::class, 'user'])->whereUuid('userId');
        Route::get('/administration/stores', [AdministrationReadController::class, 'stores']);
        Route::get('/administration/stores/{storeId}', [AdministrationReadController::class, 'store'])->whereUuid('storeId');
        Route::get('/administration/audit-logs', [AdministrationReadController::class, 'audit']);
        Route::get('/administration/verifications', [StoreVerificationReviewController::class, 'index']);
        Route::post('/administration/verifications/{submissionId}/decision', [StoreVerificationReviewController::class, 'decide'])->whereUuid('submissionId');
        Route::post('/administration/administrators/{administratorId}/permissions', [PlatformPermissionController::class, 'grant'])
            ->whereUuid('administratorId');
        Route::post('/administration/catalogue/taxonomy', [AdministrationCatalogueTaxonomyController::class, 'store']);
        Route::patch('/administration/catalogue/taxonomy/{type}/{taxonomyId}', [AdministrationCatalogueTaxonomyController::class, 'update'])
            ->whereIn('type', ['category', 'brand', 'attribute'])->whereUuid('taxonomyId');
        Route::post('/media/uploads', [MediaUploadController::class, 'requestUpload']);
        Route::post('/media/uploads/{mediaFileId}/completion', [MediaUploadController::class, 'completeUpload'])->whereUuid('mediaFileId');
        Route::get('/media/{mediaFileId}/access', [MediaUploadController::class, 'privateMediaAccess'])->whereUuid('mediaFileId');
    });
    Route::get('/stores/{storeSlug}', [PublicStoreProfileController::class, 'show']);
    Route::get('/stores/{storeSlug}/products/{productSlug}', [PublicStoreProfileController::class, 'product']);
    Route::get('/stores/{storeSlug}/products', [PublicStoreProductController::class, 'index']);
});
