# VirtualAccounts service

## Responsibility

Each store's dedicated BACHs virtual account: provisioning after the store's connected account is onboarded, status, and the account details shown to the store.

## Data ownership

`virtual_accounts`, `virtual_account_assignments`

## Commands

- `provisionStoreVirtualAccount` (idempotent; BACHs returns the same number on repeat calls)

BACHs has no endpoint to deactivate or move a virtual account, so Kobbi has no such command.

## Queries

- `getStoreVirtualAccount` (masked)
- `getStoreVirtualAccountDetails` (full, finance.manage)

## Dependencies

`VirtualAccountProviderInterface` (`BachsVirtualAccountProvider`: one NGN number per store connected account, created as the store account once its `ngn_virtual_accounts` capability is active), Stores. Deposits to a store's number land in the store's own BACHs balance, so buyers are never directed to it for order payments. See `docs/payments/payment-architecture.md`.

## Events

- `VirtualAccountProvisioned`
- `VirtualAccountProvisioningFailed`

## Authorization boundaries

`finance.view` to see the masked account and `finance.manage` for full details and provisioning. An account number alone never identifies a valid payment.
