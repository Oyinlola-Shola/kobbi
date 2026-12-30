# Registered API routes

Base path is `/api/v1`. Commands and queries enforce ownership and permissions after middleware.

Run `php artisan route:list --path=api/v1 --json` from `apps/api` to verify registration. The CSRF bootstrap route is outside this prefix.

| Method | Path | Access | Controller |
| --- | --- | --- | --- |
| GET\|HEAD | `/administration/access` | Authenticated, 5/min per user | `Administration / AdministrationReadController@access` |
| GET\|HEAD | `/administration/administrators` | Authenticated, 5/min per user | `Administration / PlatformAdministratorController@index` |
| POST | `/administration/administrators` | Authenticated, 5/min per user | `Administration / PlatformAdministratorController@store` |
| POST | `/administration/administrators/{administratorId}/permissions` | Authenticated, 5/min per user | `Administration / PlatformPermissionController@grant` |
| GET\|HEAD | `/administration/advertising/campaigns` | Authenticated, 5/min per user | `Administration / AdvertisingModerationController@index` |
| POST | `/administration/advertising/campaigns/{campaignId}/moderation` | Authenticated, 5/min per user | `Administration / AdvertisingModerationController@decide` |
| GET\|HEAD | `/administration/audit-logs` | Authenticated, 5/min per user | `Administration / AdministrationReadController@audit` |
| POST | `/administration/catalogue/taxonomy` | Authenticated, 5/min per user | `Administration / CatalogueTaxonomyController@store` |
| PATCH | `/administration/catalogue/taxonomy/{type}/{taxonomyId}` | Authenticated, 5/min per user | `Administration / CatalogueTaxonomyController@update` |
| GET\|HEAD | `/administration/dashboard` | Authenticated, 5/min per user | `Administration / AdministrationReadController@dashboard` |
| GET\|HEAD | `/administration/disputes` | Authenticated, 5/min per user | `Administration / OrderDisputeReviewController@index` |
| GET\|HEAD | `/administration/disputes/{disputeId}` | Authenticated, 5/min per user | `Administration / OrderDisputeReviewController@show` |
| POST | `/administration/disputes/{disputeId}/resolution` | Authenticated, 5/min per user | `Administration / OrderDisputeReviewController@resolve` |
| GET\|HEAD | `/administration/escrow-balances` | Authenticated, 5/min per user | `Administration / AdministrationFinanceController@escrowBalances` |
| GET\|HEAD | `/administration/ledger/transactions` | Authenticated, 5/min per user | `Administration / AdministrationFinanceController@ledger` |
| GET\|HEAD | `/administration/moderation/reports` | Authenticated, 5/min per user | `Administration / ModerationReportController@index` |
| POST | `/administration/moderation/reports/{reportId}/decision` | Authenticated, 5/min per user | `Administration / ModerationReportController@decide` |
| POST | `/administration/orders/{orderId}/risk-holds` | Authenticated, 5/min per user | `Administration / OrderRiskHoldController@place` |
| POST | `/administration/orders/{orderId}/risk-holds/release` | Authenticated, 5/min per user | `Administration / OrderRiskHoldController@release` |
| GET\|HEAD | `/administration/product-questions` | Authenticated, 5/min per user | `Administration / ProductQuestionModerationController@index` |
| POST | `/administration/product-questions/{questionId}/moderation` | Authenticated, 5/min per user | `Administration / ProductQuestionModerationController@decide` |
| GET\|HEAD | `/administration/reconciliation` | Authenticated, 5/min per user | `Administration / AdministrationFinanceController@reconciliation` |
| GET\|HEAD | `/administration/settlements` | Authenticated, 5/min per user | `Stores / SettlementStatementController@index` |
| GET\|HEAD | `/administration/stores` | Authenticated, 5/min per user | `Administration / AdministrationReadController@stores` |
| GET\|HEAD | `/administration/stores/{storeId}` | Authenticated, 5/min per user | `Administration / AdministrationReadController@store` |
| POST | `/administration/stores/{storeId}/restrictions` | Authenticated, 5/min per user | `Administration / PlatformRestrictionController@store` |
| GET\|HEAD | `/administration/support` | Authenticated, 5/min per user | `Administration / SupportController@index` |
| PUT | `/administration/support/{conversationId}/assignment` | Authenticated, 5/min per user | `Administration / SupportController@assign` |
| POST | `/administration/support/{conversationId}/escalation` | Authenticated, 5/min per user | `Administration / SupportController@escalate` |
| POST | `/administration/support/{conversationId}/notes` | Authenticated, 5/min per user | `Administration / SupportController@note` |
| PUT | `/administration/support/{conversationId}/status` | Authenticated, 5/min per user | `Administration / SupportController@status` |
| GET\|HEAD | `/administration/users` | Authenticated, 5/min per user | `Administration / AdministrationReadController@users` |
| GET\|HEAD | `/administration/users/{userId}` | Authenticated, 5/min per user | `Administration / AdministrationReadController@user` |
| POST | `/administration/users/{userId}/restrictions` | Authenticated, 5/min per user | `Administration / PlatformRestrictionController@user` |
| GET\|HEAD | `/administration/verifications` | Authenticated, 5/min per user | `Administration / StoreVerificationReviewController@index` |
| POST | `/administration/verifications/{submissionId}/decision` | Authenticated, 5/min per user | `Administration / StoreVerificationReviewController@decide` |
| GET\|HEAD | `/administration/withdrawals` | Authenticated, 5/min per user | `Administration / AdministrationWithdrawalController@index` |
| POST | `/advertising/events` | Public, rate limited | `Catalogue / AdvertisingEventController@store` |
| DELETE | `/auth/authenticator` | Authenticated, 5/min per user | `Authentication / AuthenticatorController@destroy` |
| POST | `/auth/authenticator/confirm` | Authenticated, 5/min per user | `Authentication / AuthenticatorController@confirm` |
| POST | `/auth/authenticator/setup` | Authenticated, 5/min per user | `Authentication / AuthenticatorController@begin` |
| GET\|HEAD | `/auth/devices` | Authenticated, 5/min per user | `Authentication / DeviceController@index` |
| DELETE | `/auth/devices/{type}/{id}` | Authenticated, 5/min per user | `Authentication / DeviceController@destroy` |
| POST | `/auth/email/verification` | Authenticated, 5/min per user | `Authentication / AccountCredentialController@verify` |
| POST | `/auth/email/verification/request` | Authenticated, 5/min per user | `Authentication / AccountCredentialController@sendVerification` |
| POST | `/auth/login` | Public | `Authentication / AuthenticationController@login` |
| POST | `/auth/logout` | Authenticated, 5/min per user | `Authentication / AuthenticationController@logout` |
| GET\|HEAD | `/auth/passkeys` | Authenticated, 5/min per user | `Authentication / PasskeyController@index` |
| POST | `/auth/passkeys/login/{mode}` | Public | `Authentication / PasskeyController@finishLogin` |
| POST | `/auth/passkeys/login/{mode}/options` | Public | `Authentication / PasskeyController@startLogin` |
| POST | `/auth/passkeys/registration` | Authenticated, 5/min per user | `Authentication / PasskeyController@finishRegistration` |
| POST | `/auth/passkeys/registration/options` | Authenticated, 5/min per user | `Authentication / PasskeyController@startRegistration` |
| DELETE | `/auth/passkeys/{id}` | Authenticated, 5/min per user | `Authentication / PasskeyController@destroy` |
| POST | `/auth/password/change` | Authenticated, 5/min per user | `Authentication / AccountCredentialController@change` |
| POST | `/auth/password/reset` | Public | `Authentication / AccountCredentialController@reset` |
| POST | `/auth/password/reset/request` | Public | `Authentication / AccountCredentialController@requestReset` |
| POST | `/auth/register` | Public | `Authentication / AuthenticationController@register` |
| POST | `/auth/token` | Public | `Authentication / AuthenticationController@createToken` |
| POST | `/broadcasting/auth` | Authenticated, 5/min per user | `Stores / ConversationBroadcastController@authorize` |
| POST | `/carts` | Public | `Stores / StoreCartController@store` |
| GET\|HEAD | `/carts` | Authenticated, 5/min per user | `Stores / BuyerCartController@index` |
| GET\|HEAD | `/carts/{storeId}` | Authenticated, 5/min per user | `Stores / BuyerCartController@show` |
| DELETE | `/carts/{storeId}` | Authenticated, 5/min per user | `Stores / BuyerCartController@destroy` |
| GET\|HEAD | `/carts/{storeId}/delivery-options` | Authenticated, 5/min per user | `Stores / ShippingOptionController@deliveryOptions` |
| POST | `/carts/{storeId}/items` | Authenticated, 5/min per user | `Stores / BuyerCartController@setItem` |
| PATCH | `/carts/{storeId}/items/{itemId}` | Authenticated, 5/min per user | `Stores / BuyerCartController@updateItem` |
| DELETE | `/carts/{storeId}/items/{itemId}` | Authenticated, 5/min per user | `Stores / BuyerCartController@removeItem` |
| GET\|HEAD | `/catalogue/attributes` | Public | `Catalogue / CatalogueTaxonomyController@attributes` |
| GET\|HEAD | `/catalogue/brands` | Public | `Catalogue / CatalogueTaxonomyController@brands` |
| GET\|HEAD | `/catalogue/categories` | Public | `Catalogue / CatalogueTaxonomyController@categories` |
| POST | `/checkout` | Authenticated, 5/min per user | `Stores / CheckoutController@store` |
| GET\|HEAD | `/conversations` | Authenticated, 5/min per user | `Stores / ConversationDirectoryController@index` |
| GET\|HEAD | `/conversations/{conversationId}` | Authenticated, 5/min per user | `Stores / ConversationDirectoryController@show` |
| POST | `/conversations/{conversationId}/block` | Authenticated, 5/min per user | `Stores / ConversationSupportController@block` |
| PUT | `/conversations/{conversationId}/delivery-cursor` | Authenticated, 5/min per user | `Stores / ConversationMessageController@deliveryCursor` |
| GET\|HEAD | `/conversations/{conversationId}/messages` | Authenticated, 5/min per user | `Stores / ConversationMessageController@index` |
| POST | `/conversations/{conversationId}/messages` | Authenticated, 5/min per user | `Stores / ConversationMessageController@store` |
| PUT | `/conversations/{conversationId}/read-cursor` | Authenticated, 5/min per user | `Stores / ConversationMessageController@readCursor` |
| PUT | `/conversations/{conversationId}/read/{messageId}` | Authenticated, 5/min per user | `Stores / ConversationMessageController@read` |
| POST | `/conversations/{conversationId}/reports` | Authenticated, 5/min per user | `Stores / ConversationSupportController@report` |
| GET\|HEAD | `/discovery/categories` | Public | `Catalogue / CatalogueTaxonomyController@discoveryCategories` |
| GET\|HEAD | `/discovery/categories/{categorySlug}` | Public | `Catalogue / DiscoveryController@category` |
| GET\|HEAD | `/discovery/deals` | Public | `Catalogue / DiscoveryController@deals` |
| GET\|HEAD | `/discovery/feed` | Public | `Catalogue / DiscoveryFeedController@index` |
| PUT | `/discovery/follows/{storeSlug}` | Authenticated, 5/min per user | `Catalogue / DiscoveryFeedController@follow` |
| DELETE | `/discovery/follows/{storeSlug}` | Authenticated, 5/min per user | `Catalogue / DiscoveryFeedController@unfollow` |
| GET\|HEAD | `/discovery/home` | Public | `Catalogue / DiscoveryController@home` |
| GET\|HEAD | `/discovery/index` | Public | `Catalogue / DiscoveryController@index` |
| PUT | `/discovery/personalization` | Authenticated, 5/min per user | `Catalogue / DiscoveryFeedController@updateOptIn` |
| POST | `/discovery/search-activity` | Authenticated, 5/min per user | `Catalogue / DiscoveryFeedController@recordSearch` |
| POST | `/media/uploads` | Authenticated, 5/min per user | `Media / MediaUploadController@requestUpload` |
| POST | `/media/uploads/{mediaFileId}/completion` | Authenticated, 5/min per user | `Media / MediaUploadController@completeUpload` |
| GET\|HEAD | `/media/{mediaFileId}/access` | Authenticated, 5/min per user | `Media / MediaUploadController@privateMediaAccess` |
| GET\|HEAD | `/notifications` | Authenticated, 5/min per user | `Users / InboxNotificationController@index` |
| PATCH | `/notifications/{notificationId}` | Authenticated, 5/min per user | `Users / InboxNotificationController@read` |
| GET\|HEAD | `/orders` | Authenticated, 5/min per user | `Stores / OrderController@index` |
| GET\|HEAD | `/orders/{orderId}` | Authenticated, 5/min per user | `Stores / OrderController@show` |
| POST | `/orders/{orderId}/cancellation` | Authenticated, 5/min per user | `Stores / OrderController@cancel` |
| GET\|HEAD | `/orders/{orderId}/disputes` | Authenticated, 5/min per user | `Stores / OrderDisputeController@index` |
| POST | `/orders/{orderId}/disputes` | Authenticated, 5/min per user | `Stores / OrderDisputeController@store` |
| POST | `/orders/{orderId}/disputes/{disputeId}/evidence` | Authenticated, 5/min per user | `Stores / OrderDisputeController@evidence` |
| POST | `/orders/{orderId}/receipt-confirmation` | Authenticated, 5/min per user | `Stores / OrderDeliveryController@receipt` |
| GET\|HEAD | `/orders/{orderId}/refunds` | Authenticated, 5/min per user | `Stores / OrderRefundController@index` |
| GET\|HEAD | `/orders/{orderId}/tracking` | Authenticated, 5/min per user | `Stores / OrderDeliveryController@tracking` |
| POST | `/payments` | Authenticated, 5/min per user | `Stores / MarketplacePaymentController@store` |
| GET\|HEAD | `/payments/{paymentId}` | Authenticated, 5/min per user | `Stores / MarketplacePaymentController@show` |
| GET\|HEAD | `/products/compare` | Public | `Catalogue / ProductComparisonController@index` |
| GET\|HEAD | `/products/{productId}/questions` | Public | `Catalogue / ProductQuestionController@index` |
| POST | `/products/{productId}/questions` | Authenticated, 5/min per user | `Catalogue / ProductQuestionController@ask` |
| POST | `/products/{productId}/questions/{questionId}/answers` | Authenticated, 5/min per user | `Catalogue / ProductQuestionController@answerForProduct` |
| GET\|HEAD | `/products/{productId}/reviews` | Public | `Catalogue / ProductReviewController@index` |
| POST | `/products/{productId}/reviews` | Authenticated, 5/min per user | `Catalogue / ProductReviewController@store` |
| PATCH | `/products/{productId}/reviews/{reviewId}` | Authenticated, 5/min per user | `Catalogue / ProductReviewController@update` |
| GET\|HEAD | `/search/results` | Public | `Catalogue / SearchResultsController@index` |
| GET\|HEAD | `/search/suggestions` | Public | `Catalogue / SearchController@suggestions` |
| POST | `/store-invitations/accept` | Authenticated, 5/min per user | `Stores / StoreManagementController@accept` |
| POST | `/stores` | Authenticated, 5/min per user | `Stores / StoreController@store` |
| GET\|HEAD | `/stores/{storeId}/subscription` | Authenticated, store owner, 5/min per user | `Stores / StoreSubscriptionController@show` |
| POST | `/stores/{storeId}/subscription` | Authenticated, store owner, 5/min per user | `Stores / StoreSubscriptionController@store` |
| POST | `/stores/{storeId}/subscription/portal` | Authenticated, store owner, strong authentication | `Stores / StoreSubscriptionController@portal` |
| GET\|HEAD | `/stores/{storeId}/opening-payment` | Authenticated, store owner, 5/min per user | `Stores / StoreOpeningPaymentController@show` |
| POST | `/stores/{storeId}/opening-payment` | Authenticated, store owner, 5/min per user | `Stores / StoreOpeningPaymentController@store` |
| GET\|HEAD | `/stores/{storeId}/advertising/campaigns` | Authenticated, 5/min per user | `Stores / StoreAdvertisingCampaignController@index` |
| POST | `/stores/{storeId}/advertising/campaigns` | Authenticated, 5/min per user | `Stores / StoreAdvertisingCampaignController@save` |
| GET\|HEAD | `/stores/{storeId}/advertising/campaigns/{campaignId}` | Authenticated, 5/min per user | `Stores / StoreAdvertisingCampaignController@show` |
| PATCH | `/stores/{storeId}/advertising/campaigns/{campaignId}` | Authenticated, 5/min per user | `Stores / StoreAdvertisingCampaignController@save` |
| POST | `/stores/{storeId}/advertising/campaigns/{campaignId}/fund` | Authenticated, 5/min per user | `Stores / AdvertisingFundingController@store` |
| POST | `/stores/{storeId}/advertising/campaigns/{campaignId}/checkout` | Authenticated, 5/min per user | `Stores / AdvertisingCheckoutController@store` |
| POST | `/stores/{storeId}/advertising/campaigns/{campaignId}/resume` | Authenticated, 5/min per user | `Stores / StoreAdvertisingCampaignController@resume` |
| POST | `/stores/{storeId}/advertising/campaigns/{campaignId}/pause` | Authenticated, 5/min per user | `Stores / StoreAdvertisingCampaignController@pause` |
| GET\|HEAD | `/stores/{storeId}/can-sell` | Authenticated, 5/min per user | `Stores / StoreCanSellController@show` |
| GET\|HEAD | `/stores/{storeId}/collections` | Authenticated, 5/min per user | `Stores / StoreCollectionController@index` |
| POST | `/stores/{storeId}/collections` | Authenticated, 5/min per user | `Stores / StoreCollectionController@store` |
| PATCH | `/stores/{storeId}/collections/{collectionId}` | Authenticated, 5/min per user | `Stores / StoreCollectionController@update` |
| POST | `/stores/{storeId}/collections/{collectionId}/publish` | Authenticated, 5/min per user | `Stores / StoreCollectionController@publish` |
| POST | `/stores/{storeId}/collections/{collectionId}/unpublish` | Authenticated, 5/min per user | `Stores / StoreCollectionController@unpublish` |
| GET\|HEAD | `/stores/{storeId}/conversations` | Authenticated, 5/min per user | `Stores / ConversationDirectoryController@storeIndex` |
| GET\|HEAD | `/stores/{storeId}/deliveries` | Authenticated, 5/min per user | `Stores / OrderDeliveryController@index` |
| POST | `/stores/{storeId}/deliveries` | Authenticated, 5/min per user | `Stores / OrderDeliveryController@store` |
| GET\|HEAD | `/stores/{storeId}/inventory` | Authenticated, 5/min per user | `Stores / StoreInventoryController@index` |
| GET\|HEAD | `/stores/{storeId}/inventory/movements` | Authenticated, 5/min per user | `Stores / StoreInventoryController@movements` |
| GET\|HEAD | `/stores/{storeId}/inventory/{variantId}/movements` | Authenticated, 5/min per user | `Stores / StoreInventoryController@movements` |
| DELETE | `/stores/{storeId}/media/{mediaFileId}` | Authenticated, 5/min per user | `Stores / StoreMediaController@destroy` |
| GET\|HEAD | `/stores/{storeId}/members` | Authenticated, 5/min per user | `Stores / StoreManagementController@members` |
| POST | `/stores/{storeId}/members` | Authenticated, 5/min per user | `Stores / StoreManagementController@invite` |
| POST | `/stores/{storeId}/members/invitations` | Authenticated, 5/min per user | `Stores / StoreManagementController@invite` |
| POST | `/stores/{storeId}/members/invitations/accept` | Authenticated, 5/min per user | `Stores / StoreManagementController@acceptForStore` |
| PATCH | `/stores/{storeId}/members/{memberId}` | Authenticated, 5/min per user | `Stores / StoreManagementController@change` |
| DELETE | `/stores/{storeId}/members/{memberId}` | Authenticated, 5/min per user | `Stores / StoreManagementController@remove` |
| POST | `/stores/{storeId}/onboarding-links` | Authenticated, 5/min per user | `Stores / SellerVerificationController@store` |
| GET\|HEAD | `/stores/{storeId}/orders` | Authenticated, 5/min per user | `Stores / OrderController@storeIndex` |
| GET\|HEAD | `/stores/{storeId}/orders/{orderId}` | Authenticated, 5/min per user | `Stores / OrderController@storeShow` |
| GET\|HEAD | `/stores/{storeId}/products/drafts` | Authenticated, 5/min per user | `Stores / StoreProductController@index` |
| POST | `/stores/{storeId}/products/drafts` | Authenticated, 5/min per user | `Stores / StoreProductController@store` |
| PATCH | `/stores/{storeId}/products/drafts/{productId}` | Authenticated, 5/min per user | `Stores / StoreProductController@update` |
| POST | `/stores/{storeId}/products/drafts/{productId}/variants` | Authenticated, 5/min per user | `Stores / StoreProductVariantController@store` |
| PATCH | `/stores/{storeId}/products/drafts/{productId}/variants/{variantId}` | Authenticated, 5/min per user | `Stores / StoreProductVariantController@update` |
| DELETE | `/stores/{storeId}/products/drafts/{productId}/variants/{variantId}` | Authenticated, 5/min per user | `Stores / StoreProductVariantController@destroy` |
| DELETE | `/stores/{storeId}/products/{productId}` | Authenticated, 5/min per user | `Stores / StoreProductController@archive` |
| GET\|HEAD | `/stores/{storeId}/products/{productId}/commerce-history` | Authenticated, 5/min per user | `Stores / ProductCommerceHistoryController@index` |
| POST | `/stores/{storeId}/products/{productId}/publish` | Authenticated, 5/min per user | `Stores / StoreProductController@publish` |
| POST | `/stores/{storeId}/products/{productId}/questions/{questionId}/answer` | Authenticated, 5/min per user | `Catalogue / ProductQuestionController@answer` |
| POST | `/stores/{storeId}/products/{productId}/unpublish` | Authenticated, 5/min per user | `Stores / StoreProductController@unpublish` |
| GET\|HEAD | `/stores/{storeId}/roles` | Authenticated, 5/min per user | `Stores / StoreManagementController@roles` |
| POST | `/stores/{storeId}/roles` | Authenticated, 5/min per user | `Stores / StoreManagementController@createRole` |
| PATCH | `/stores/{storeId}/roles/{roleId}` | Authenticated, 5/min per user | `Stores / StoreManagementController@updateRole` |
| DELETE | `/stores/{storeId}/roles/{roleId}` | Authenticated, 5/min per user | `Stores / StoreManagementController@deleteRole` |
| GET\|HEAD | `/stores/{storeId}/settings` | Authenticated, 5/min per user | `Stores / StoreManagementController@settings` |
| PATCH | `/stores/{storeId}/settings` | Authenticated, 5/min per user | `Stores / StoreManagementController@updateSettings` |
| GET\|HEAD | `/stores/{storeId}/settlements` | Authenticated, 5/min per user | `Stores / SettlementStatementController@index` |
| GET\|HEAD | `/stores/{storeId}/shipping-options` | Authenticated, 5/min per user | `Stores / ShippingOptionController@index` |
| POST | `/stores/{storeId}/shipping-options` | Authenticated, 5/min per user | `Stores / ShippingOptionController@save` |
| PATCH | `/stores/{storeId}/shipping-options/{optionId}` | Authenticated, 5/min per user | `Stores / ShippingOptionController@save` |
| GET\|HEAD | `/stores/{storeId}/stock-movements` | Authenticated, 5/min per user | `Stores / StoreInventoryController@movements` |
| POST | `/stores/{storeId}/variants/{variantId}/inventory/adjustments` | Authenticated, 5/min per user | `Stores / StoreInventoryController@adjust` |
| GET\|HEAD | `/stores/{storeId}/verification` | Authenticated, 5/min per user | `Stores / SellerVerificationController@show` |
| GET\|HEAD | `/stores/{storeId}/verification/evidence` | Authenticated, 5/min per user | `Stores / StoreVerificationEvidenceController@show` |
| POST | `/stores/{storeId}/verification/evidence` | Authenticated, 5/min per user | `Stores / StoreVerificationEvidenceController@store` |
| DELETE | `/stores/{storeId}/verification/evidence/{mediaFileId}` | Authenticated, 5/min per user | `Stores / StoreVerificationEvidenceController@destroy` |
| GET\|HEAD | `/stores/{storeId}/virtual-accounts` | Authenticated, 5/min per user | `Stores / StoreVirtualAccountController@show` |
| POST | `/stores/{storeId}/virtual-accounts` | Authenticated, 5/min per user | `Stores / StoreVirtualAccountController@store` |
| GET\|HEAD | `/stores/{storeId}/wallet` | Authenticated, 5/min per user | `Stores / StoreWalletController@show` |
| GET\|HEAD | `/stores/{storeId}/wallet/transactions` | Authenticated, 5/min per user | `Stores / StoreWalletController@transactions` |
| GET\|HEAD | `/stores/{storeId}/withdrawals` | Authenticated, 5/min per user | `Stores / StoreWithdrawalController@index` |
| POST | `/stores/{storeId}/withdrawals` | Authenticated, 5/min per user | `Stores / StoreWithdrawalController@store` |
| GET\|HEAD | `/stores/{storeSlug}` | Public | `Stores / PublicStoreProfileController@show` |
| POST | `/stores/{storeSlug}/conversations` | Authenticated, 5/min per user | `Stores / StoreConversationController@store` |
| GET\|HEAD | `/stores/{storeSlug}/products` | Public | `Stores / PublicStoreProductController@index` |
| GET\|HEAD | `/stores/{storeSlug}/products/{productSlug}` | Public | `Stores / PublicStoreProfileController@product` |
| GET\|HEAD | `/users/me` | Authenticated, 5/min per user | `Users / AuthenticatedUserController@showAuthenticatedUser` |
| PATCH | `/users/me` | Authenticated, 5/min per user | `Users / UserProfileController@update` |
| GET\|HEAD | `/users/me/activity` | Authenticated, 5/min per user | `Users / UserActivityController@index` |
| GET\|HEAD | `/users/me/addresses` | Authenticated, 5/min per user | `Users / UserAddressController@index` |
| POST | `/users/me/addresses` | Authenticated, 5/min per user | `Users / UserAddressController@store` |
| PATCH | `/users/me/addresses/{addressId}` | Authenticated, 5/min per user | `Users / UserAddressController@update` |
| DELETE | `/users/me/addresses/{addressId}` | Authenticated, 5/min per user | `Users / UserAddressController@destroy` |
| GET\|HEAD | `/users/me/preferences` | Authenticated, 5/min per user | `Users / UserPreferencesController@show` |
| PATCH | `/users/me/preferences` | Authenticated, 5/min per user | `Users / UserPreferencesController@update` |
| GET\|HEAD | `/users/me/stores` | Authenticated, 5/min per user | `Stores / StoreController@index` |
| POST | `/webhooks/payments/bachs` | Signature, rate limited | `Stores / PaymentWebhookController@store` |
