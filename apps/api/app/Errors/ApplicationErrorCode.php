<?php

declare(strict_types=1);

namespace App\Errors;

enum ApplicationErrorCode: string
{
    case EmailAddressAlreadyRegistered = 'EMAIL_ADDRESS_ALREADY_REGISTERED';
    case PaymentProviderNotConfigured = 'PAYMENT_PROVIDER_NOT_CONFIGURED';
    case PaymentProviderRequestFailed = 'PAYMENT_PROVIDER_REQUEST_FAILED';
    case PaymentProviderResponseInvalid = 'PAYMENT_PROVIDER_RESPONSE_INVALID';
    case PaymentProviderFundsNotYetSettled = 'PAYMENT_PROVIDER_FUNDS_NOT_YET_SETTLED';
    case MoneyCurrencyMismatch = 'MONEY_CURRENCY_MISMATCH';
    case UnsupportedCurrency = 'UNSUPPORTED_CURRENCY';
    case StoreAccountProvisioningUnresolved = 'STORE_ACCOUNT_PROVISIONING_UNRESOLVED';
    case StorePayoutScheduleNotManual = 'STORE_PAYOUT_SCHEDULE_NOT_MANUAL';
    case StoreAccountConfigurationUnsafe = 'STORE_ACCOUNT_CONFIGURATION_UNSAFE';
    case AuthenticatorAlreadyEnabled = 'AUTHENTICATOR_ALREADY_ENABLED';
    case StoreOwnerMembershipProtected = 'STORE_OWNER_MEMBERSHIP_PROTECTED';
    case StoreMemberInvitationConflict = 'STORE_MEMBER_INVITATION_CONFLICT';
    case StoreMemberInvitationInvalid = 'STORE_MEMBER_INVITATION_INVALID';
    case StoreRoleProtected = 'STORE_ROLE_PROTECTED';
    case MediaUploadVerificationFailed = 'MEDIA_UPLOAD_VERIFICATION_FAILED';
    case ProductNotDraft = 'PRODUCT_NOT_DRAFT';
    case InsufficientInventory = 'INSUFFICIENT_INVENTORY';
    case ProductImageUnavailable = 'PRODUCT_IMAGE_UNAVAILABLE';
    case ProductPublicationRequirements = 'PRODUCT_PUBLICATION_REQUIREMENTS';
    case VariantHasStock = 'VARIANT_HAS_STOCK';
    case CategoryUnavailable = 'CATEGORY_UNAVAILABLE';
    case CollectionArchived = 'COLLECTION_ARCHIVED';
    case CollectionProductUnavailable = 'COLLECTION_PRODUCT_UNAVAILABLE';
    case CartStockUnavailable = 'CART_STOCK_UNAVAILABLE';
    case CheckoutUnavailable = 'CHECKOUT_UNAVAILABLE';
    case IdempotencyConflict = 'IDEMPOTENCY_CONFLICT';
    case ProductReviewUnavailable = 'PRODUCT_REVIEW_UNAVAILABLE';
    case InvalidPaymentWebhookSignature = 'INVALID_PAYMENT_WEBHOOK_SIGNATURE';
    case LedgerPostingInvalid = 'LEDGER_POSTING_INVALID';
    case DeliveryUnavailable = 'DELIVERY_UNAVAILABLE';
    case OrderReceiptUnavailable = 'ORDER_RECEIPT_UNAVAILABLE';
    case OrderDisputeUnavailable = 'ORDER_DISPUTE_UNAVAILABLE';
    case VerifiedPaymentMismatch = 'VERIFIED_PAYMENT_MISMATCH';
    case EscrowNotEligible = 'ESCROW_NOT_ELIGIBLE';
    case AdvertisingCampaignNotEditable = 'ADVERTISING_CAMPAIGN_NOT_EDITABLE';
    case AdvertisingEventUnavailable = 'ADVERTISING_EVENT_UNAVAILABLE';
    case WithdrawalUnavailable = 'WITHDRAWAL_UNAVAILABLE';
    case PaymentUnavailable = 'PAYMENT_UNAVAILABLE';
    case OrderCannotBeCancelled = 'ORDER_CANNOT_BE_CANCELLED';
}
