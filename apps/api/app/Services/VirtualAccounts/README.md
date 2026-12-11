# VirtualAccounts service

## Responsibility

Dedicated virtual accounts mapped to stores: provisioning, status, assignment history, and mapping of incoming transfers to stores.

## Data ownership

`virtual_accounts`, `virtual_account_assignments`

## Commands

- `provisionStoreVirtualAccount`
- `deactivateStoreVirtualAccount`
- `reassignVirtualAccount` (administration, if the provider supports it)

## Queries

- `getStoreVirtualAccount` (masked)
- `getStoreVirtualAccountDetails` (full, finance.manage)
- `findActiveAssignmentByProviderAccountReference`

## Dependencies

`VirtualAccountProviderInterface` (BACHs adapter; capability unconfirmed), Stores.

## Events

- `VirtualAccountProvisioned`
- `VirtualAccountProvisioningFailed`

## Authorization boundaries

`finance.view` to see the masked account and `finance.manage` for full details and provisioning. An account number alone never identifies a valid payment.
