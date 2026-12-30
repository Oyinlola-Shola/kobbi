<?php

use App\Controllers\Api\V1\Administration\OrderRiskHoldController;
use App\Controllers\Api\V1\Administration\PlatformAdministratorController;
use App\Controllers\Api\V1\Stores\OrderRefundController;
use App\Controllers\Api\V1\Stores\AdvertisingFundingController;
use App\Controllers\Api\V1\Stores\AdvertisingCheckoutController;
use App\Controllers\Api\V1\Stores\SettlementStatementController;
use App\Controllers\Api\V1\Stores\StoreWithdrawalController;
use App\Controllers\Api\V1\Stores\StoreOpeningPaymentController;
use App\Controllers\Api\V1\Stores\StoreSubscriptionController;
use App\Controllers\Api\V1\Administration\AdministrationWithdrawalController;

use App\Controllers\Api\V1\Stores\StoreAdvertisingCampaignController;
use App\Controllers\Api\V1\Administration\AdvertisingModerationController;

use App\Controllers\Api\V1\Administration\AdministrationFinanceController;

use App\Controllers\Api\V1\Stores\StoreVirtualAccountController;
use App\Controllers\Api\V1\Stores\ShippingOptionController;
use App\Controllers\Api\V1\Stores\CheckoutController;
use App\Controllers\Api\V1\Stores\OrderController;
use App\Controllers\Api\V1\Stores\OrderDeliveryController;
use App\Controllers\Api\V1\Stores\OrderDisputeController;
use App\Controllers\Api\V1\Administration\OrderDisputeReviewController;
use App\Controllers\Api\V1\Stores\MarketplacePaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/stores/{storeId}/subscription', [StoreSubscriptionController::class, 'show'])->whereUuid('storeId');
Route::post('/stores/{storeId}/subscription', [StoreSubscriptionController::class, 'store'])->whereUuid('storeId');
Route::post('/stores/{storeId}/subscription/portal', [StoreSubscriptionController::class, 'portal'])->whereUuid('storeId')->middleware('throttle:authentication');
Route::get('/stores/{storeId}/opening-payment', [StoreOpeningPaymentController::class, 'show'])->whereUuid('storeId');
Route::post('/stores/{storeId}/opening-payment', [StoreOpeningPaymentController::class, 'store'])->whereUuid('storeId');
Route::get('/stores/{storeId}/shipping-options', [ShippingOptionController::class, 'index'])->whereUuid('storeId');
Route::post('/stores/{storeId}/shipping-options', [ShippingOptionController::class, 'save'])->whereUuid('storeId');
Route::patch('/stores/{storeId}/shipping-options/{optionId}', [ShippingOptionController::class, 'save'])->whereUuid('storeId')->whereUuid('optionId');
Route::get('/carts/{storeId}/delivery-options', [ShippingOptionController::class, 'deliveryOptions'])->whereUuid('storeId');
Route::post('/payments', [MarketplacePaymentController::class, 'store']);
Route::get('/payments/{paymentId}', [MarketplacePaymentController::class, 'show'])->whereUuid('paymentId');
Route::post('/checkout', [CheckoutController::class, 'store']);
Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/{orderId}', [OrderController::class, 'show'])->whereUuid('orderId');
Route::post('/orders/{orderId}/cancellation', [OrderController::class, 'cancel'])->whereUuid('orderId');
Route::get('/stores/{storeId}/orders', [OrderController::class, 'storeIndex'])->whereUuid('storeId');
Route::get('/stores/{storeId}/orders/{orderId}', [OrderController::class, 'storeShow'])->whereUuid('storeId')->whereUuid('orderId');

Route::get('/stores/{storeId}/deliveries', [OrderDeliveryController::class, 'index'])->whereUuid('storeId');
Route::post('/stores/{storeId}/deliveries', [OrderDeliveryController::class, 'store'])->whereUuid('storeId');
Route::get('/orders/{orderId}/tracking', [OrderDeliveryController::class, 'tracking'])->whereUuid('orderId');
Route::post('/orders/{orderId}/receipt-confirmation', [OrderDeliveryController::class, 'receipt'])->whereUuid('orderId');

Route::get('/orders/{orderId}/disputes', [OrderDisputeController::class, 'index'])->whereUuid('orderId');
Route::post('/orders/{orderId}/disputes', [OrderDisputeController::class, 'store'])->whereUuid('orderId');
Route::post('/orders/{orderId}/disputes/{disputeId}/evidence', [OrderDisputeController::class, 'evidence'])->whereUuid('orderId')->whereUuid('disputeId');
Route::get('/administration/disputes', [OrderDisputeReviewController::class, 'index']);
Route::get('/administration/disputes/{disputeId}', [OrderDisputeReviewController::class, 'show'])->whereUuid('disputeId');
Route::post('/administration/disputes/{disputeId}/resolution', [OrderDisputeReviewController::class, 'resolve'])
    ->whereUuid('disputeId')->middleware('throttle:authentication');

Route::get('/stores/{storeId}/virtual-accounts', [StoreVirtualAccountController::class, 'show'])->whereUuid('storeId');
Route::post('/stores/{storeId}/virtual-accounts', [StoreVirtualAccountController::class, 'store'])->whereUuid('storeId')->middleware('throttle:authentication');

Route::get('/administration/ledger/transactions', [AdministrationFinanceController::class, 'ledger']);
Route::get('/administration/escrow-balances', [AdministrationFinanceController::class, 'escrowBalances']);
Route::get('/administration/reconciliation', [AdministrationFinanceController::class, 'reconciliation']);

Route::get('/stores/{storeId}/advertising/campaigns', [StoreAdvertisingCampaignController::class, 'index'])->whereUuid('storeId');
Route::post('/stores/{storeId}/advertising/campaigns', [StoreAdvertisingCampaignController::class, 'save'])->whereUuid('storeId');
Route::get('/stores/{storeId}/advertising/campaigns/{campaignId}', [StoreAdvertisingCampaignController::class, 'show'])->whereUuid('storeId')->whereUuid('campaignId');
Route::patch('/stores/{storeId}/advertising/campaigns/{campaignId}', [StoreAdvertisingCampaignController::class, 'save'])->whereUuid('storeId')->whereUuid('campaignId');
Route::post('/stores/{storeId}/advertising/campaigns/{campaignId}/resume', [StoreAdvertisingCampaignController::class, 'resume'])->whereUuid('storeId')->whereUuid('campaignId');
Route::post('/stores/{storeId}/advertising/campaigns/{campaignId}/pause', [StoreAdvertisingCampaignController::class, 'pause'])->whereUuid('storeId')->whereUuid('campaignId');
Route::get('/administration/advertising/campaigns', [AdvertisingModerationController::class, 'index']);
Route::post('/administration/advertising/campaigns/{campaignId}/moderation', [AdvertisingModerationController::class, 'decide'])->whereUuid('campaignId');

Route::get('/stores/{storeId}/withdrawals', [StoreWithdrawalController::class, 'index'])->whereUuid('storeId');
Route::post('/stores/{storeId}/withdrawals', [StoreWithdrawalController::class, 'store'])->whereUuid('storeId')->middleware('throttle:authentication');
Route::get('/administration/withdrawals', [AdministrationWithdrawalController::class, 'index']);

Route::get('/stores/{storeId}/settlements', [SettlementStatementController::class, 'index'])->whereUuid('storeId');
Route::get('/administration/settlements', [SettlementStatementController::class, 'index']);

Route::post('/stores/{storeId}/advertising/campaigns/{campaignId}/checkout', [AdvertisingCheckoutController::class, 'store'])->whereUuid('storeId')->whereUuid('campaignId');
Route::post('/stores/{storeId}/advertising/campaigns/{campaignId}/fund', [AdvertisingFundingController::class, 'store'])->whereUuid('storeId')->whereUuid('campaignId');

Route::get('/orders/{orderId}/refunds', [OrderRefundController::class, 'index'])->whereUuid('orderId');

Route::post('/administration/orders/{orderId}/risk-holds', [OrderRiskHoldController::class, 'place'])->whereUuid('orderId')->middleware('throttle:authentication');
Route::post('/administration/orders/{orderId}/risk-holds/release', [OrderRiskHoldController::class, 'release'])->whereUuid('orderId')->middleware('throttle:authentication');

Route::get('/administration/administrators', [PlatformAdministratorController::class, 'index']);
Route::post('/administration/administrators', [PlatformAdministratorController::class, 'store'])->middleware('throttle:authentication');

Route::get('/stores/{storeId}/products/{productId}/commerce-history',
    [\App\Controllers\Api\V1\Stores\ProductCommerceHistoryController::class, 'index'])->whereUuid('storeId')->whereUuid('productId');
