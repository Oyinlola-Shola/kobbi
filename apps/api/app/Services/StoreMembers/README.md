# StoreMembers service

## Responsibility

Manages which Users act for which stores, and answers the central authorization question: does this User have this permission in this store? The current implementation persists system role grants per store and exposes permission-checked listing, invitations, role changes, and deactivation through `StorePolicy`. Custom role management is not yet implemented.

## Data ownership

`store_members`, `store_roles`, `store_permissions`, `store_role_permissions`

## Commands

- `inviteStoreMember`
- `acceptStoreMemberInvitation`
- `changeStoreMemberRole`
- `removeStoreMember`

## Queries

- `verifyStoreMemberHasPermission`
- `canAssignStoreMemberRole`
- `getStoreMembers`
- `getStoreMembership`

## Dependencies

`StoreRolePermissionDefaults` defines the reusable system-role grants. `StoreMemberRole` and `StorePermission` define identifiers. `StoreRoles` and Users are service dependencies.

## Invitations

Store managers can invite an email address to an assignable role. Invitation links contain a 256-bit random token in the URL fragment; only its SHA-256 hash is stored. Links expire after 72 hours and a new invitation invalidates the previous pending invitation for that store and email. Acceptance requires an authenticated, email-verified User whose email matches the invitation. Acceptance is atomic and single-use. The owner role cannot be assigned through invitations. Role management is owned by the StoreRoles service; actors can grant only permissions they hold, and system roles cannot be modified or deleted.

## Authorization boundaries

Managing members requires `members.manage`. The owner's membership cannot be removed or demoted except through an ownership transfer. Every policy on store-owned resources calls `verifyStoreMemberHasPermission`.
