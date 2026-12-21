# Registered API routes

Base path is `/api/v1`. This inventory lists Laravel registrations, not authorization guarantees. Commands and queries enforce ownership and permissions after middleware.

Run `php artisan route:list --path=api/v1 --json` from `apps/api` to verify the current registration. The CSRF bootstrap route is outside this prefix.

| Method | Path | Access | Controller |
| --- | --- | --- | --- |
| POST | `/administration/administrators/{administratorId}/permissions` | Authenticated, 5/min per user | `Administration / PlatformPermissionController@grant` |
| POST | `/administration/catalogue/taxonomy` | Authenticated, 5/min per user | `Administration / CatalogueTaxonomyController@store` |
| PATCH | `/administration/catalogue/taxonomy/{type}/{taxonomyId}` | Authenticated, 5/min per user | `Administration / CatalogueTaxonomyController@update` |
| GET\|HEAD | `/administration/verifications` | Authenticated, 5/min per user | `Administration / StoreVerificationReviewController@index` |
| POST | `/administration/verifications/{submissionId}/decision` | Authenticated, 5/min per user | `Administration / StoreVerificationReviewController@decide` |
| DELETE | `/auth/authenticator` | Authenticated, 5/min per user, authentication throttle | `Authentication / AuthenticatorController@destroy` |
| POST | `/auth/authenticator/confirm` | Authenticated, 5/min per user, authentication throttle | `Authentication / AuthenticatorController@confirm` |
| POST | `/auth/authenticator/setup` | Authenticated, 5/min per user, authentication throttle | `Authentication / AuthenticatorController@begin` |
| GET\|HEAD | `/auth/devices` | Authenticated, 5/min per user | `Authentication / DeviceController@index` |
| DELETE | `/auth/devices/{type}/{id}` | Authenticated, 5/min per user | `Authentication / DeviceController@destroy` |
| POST | `/auth/email/verification` | Authenticated, 5/min per user, authentication throttle | `Authentication / AccountCredentialController@verify` |
| POST | `/auth/email/verification/request` | Authenticated, 5/min per user, authentication throttle | `Authentication / AccountCredentialController@sendVerification` |
| POST | `/auth/login` | Public, authentication throttle, Turnstile | `Authentication / AuthenticationController@login` |
| POST | `/auth/logout` | Authenticated, 5/min per user | `Authentication / AuthenticationController@logout` |
| GET\|HEAD | `/auth/passkeys` | Authenticated, 5/min per user | `Authentication / PasskeyController@index` |
| POST | `/auth/passkeys/login/{mode}` | Public, authentication throttle, Turnstile | `Authentication / PasskeyController@finishLogin` |
| POST | `/auth/passkeys/login/{mode}/options` | Public, authentication throttle | `Authentication / PasskeyController@startLogin` |
| POST | `/auth/passkeys/registration` | Authenticated, 5/min per user, authentication throttle | `Authentication / PasskeyController@finishRegistration` |
| POST | `/auth/passkeys/registration/options` | Authenticated, 5/min per user, authentication throttle | `Authentication / PasskeyController@startRegistration` |
| DELETE | `/auth/passkeys/{id}` | Authenticated, 5/min per user, authentication throttle | `Authentication / PasskeyController@destroy` |
| POST | `/auth/password/change` | Authenticated, 5/min per user, authentication throttle | `Authentication / AccountCredentialController@change` |
| POST | `/auth/password/reset` | Public, authentication throttle | `Authentication / AccountCredentialController@reset` |
| POST | `/auth/password/reset/request` | Public, authentication throttle | `Authentication / AccountCredentialController@requestReset` |
| POST | `/auth/register` | Public, authentication throttle, Turnstile | `Authentication / AuthenticationController@register` |
| POST | `/auth/token` | Public, authentication throttle, Turnstile | `Authentication / AuthenticationController@createToken` |
| POST | `/carts` | Public | `Stores / StoreCartController@store` |
| GET\|HEAD | `/catalogue/attributes` | Public | `Catalogue / CatalogueTaxonomyController@attributes` |
| GET\|HEAD | `/catalogue/brands` | Public | `Catalogue / CatalogueTaxonomyController@brands` |
| GET\|HEAD | `/catalogue/categories` | Public | `Catalogue / CatalogueTaxonomyController@categories` |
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
| GET\|HEAD | `/search/suggestions` | Public | `Catalogue / SearchController@suggestions` |
| POST | `/stores` | Authenticated, 5/min per user | `Stores / StoreController@store` |
| GET\|HEAD | `/stores/{storeId}/collections` | Authenticated, 5/min per user | `Stores / StoreCollectionController@index` |
| POST | `/stores/{storeId}/collections` | Authenticated, 5/min per user | `Stores / StoreCollectionController@store` |
| PATCH | `/stores/{storeId}/collections/{collectionId}` | Authenticated, 5/min per user | `Stores / StoreCollectionController@update` |
| POST | `/stores/{storeId}/collections/{collectionId}/publish` | Authenticated, 5/min per user | `Stores / StoreCollectionController@publish` |
| POST | `/stores/{storeId}/collections/{collectionId}/unpublish` | Authenticated, 5/min per user | `Stores / StoreCollectionController@unpublish` |
| GET\|HEAD | `/stores/{storeId}/inventory` | Authenticated, 5/min per user | `Stores / StoreInventoryController@index` |
| DELETE | `/stores/{storeId}/media/{mediaFileId}` | Authenticated, 5/min per user | `Stores / StoreMediaController@destroy` |
| POST | `/stores/{storeId}/onboarding-links` | Authenticated, 5/min per user | `Stores / SellerVerificationController@store` |
| GET\|HEAD | `/stores/{storeId}/products/drafts` | Authenticated, 5/min per user | `Stores / StoreProductController@index` |
| POST | `/stores/{storeId}/products/drafts` | Authenticated, 5/min per user | `Stores / StoreProductController@store` |
| PATCH | `/stores/{storeId}/products/drafts/{productId}` | Authenticated, 5/min per user | `Stores / StoreProductController@update` |
| POST | `/stores/{storeId}/products/drafts/{productId}/variants` | Authenticated, 5/min per user | `Stores / StoreProductVariantController@store` |
| PATCH | `/stores/{storeId}/products/drafts/{productId}/variants/{variantId}` | Authenticated, 5/min per user | `Stores / StoreProductVariantController@update` |
| DELETE | `/stores/{storeId}/products/drafts/{productId}/variants/{variantId}` | Authenticated, 5/min per user | `Stores / StoreProductVariantController@destroy` |
| DELETE | `/stores/{storeId}/products/{productId}` | Authenticated, 5/min per user | `Stores / StoreProductController@archive` |
| POST | `/stores/{storeId}/products/{productId}/publish` | Authenticated, 5/min per user | `Stores / StoreProductController@publish` |
| POST | `/stores/{storeId}/products/{productId}/unpublish` | Authenticated, 5/min per user | `Stores / StoreProductController@unpublish` |
| POST | `/stores/{storeId}/variants/{variantId}/inventory/adjustments` | Authenticated, 5/min per user | `Stores / StoreInventoryController@adjust` |
| GET\|HEAD | `/stores/{storeId}/verification` | Authenticated, 5/min per user | `Stores / SellerVerificationController@show` |
| GET\|HEAD | `/stores/{storeId}/verification/evidence` | Authenticated, 5/min per user | `Stores / StoreVerificationEvidenceController@show` |
| POST | `/stores/{storeId}/verification/evidence` | Authenticated, 5/min per user | `Stores / StoreVerificationEvidenceController@store` |
| DELETE | `/stores/{storeId}/verification/evidence/{mediaFileId}` | Authenticated, 5/min per user | `Stores / StoreVerificationEvidenceController@destroy` |
| GET\|HEAD | `/stores/{storeSlug}` | Public | `Stores / PublicStoreProfileController@show` |
| POST | `/stores/{storeSlug}/conversations` | Authenticated, 5/min per user | `Stores / StoreConversationController@store` |
| GET\|HEAD | `/stores/{storeSlug}/products` | Public | `Stores / PublicStoreProductController@index` |
| GET\|HEAD | `/stores/{storeSlug}/products/{productSlug}` | Public | `Stores / PublicStoreProfileController@product` |
| GET\|HEAD | `/users/me` | Authenticated, 5/min per user | `Users / AuthenticatedUserController@showAuthenticatedUser` |
| PATCH | `/users/me` | Authenticated, 5/min per user | `Users / UserProfileController@update` |
| GET\|HEAD | `/users/me/addresses` | Authenticated, 5/min per user | `Users / UserAddressController@index` |
| POST | `/users/me/addresses` | Authenticated, 5/min per user | `Users / UserAddressController@store` |
| PATCH | `/users/me/addresses/{addressId}` | Authenticated, 5/min per user | `Users / UserAddressController@update` |
| DELETE | `/users/me/addresses/{addressId}` | Authenticated, 5/min per user | `Users / UserAddressController@destroy` |
| GET\|HEAD | `/users/me/preferences` | Authenticated, 5/min per user | `Users / UserPreferencesController@show` |
| PATCH | `/users/me/preferences` | Authenticated, 5/min per user | `Users / UserPreferencesController@update` |
| GET\|HEAD | `/users/me/stores` | Authenticated, 5/min per user | `Stores / StoreController@index` |
