# StoreMembers service

## Responsibility

Manages which Users act for which stores, and answers the central authorization question: does this User have this permission in this store?

## Data ownership

`store_members`

## Commands

- `inviteStoreMember`
- `acceptStoreMemberInvitation`
- `changeStoreMemberRole`
- `removeStoreMember`

## Queries

- `verifyStoreMemberHasPermission`
- `getStoreMembers`
- `getStoreMembership`

## Dependencies

StoreRoles for role permissions, and Users.

## Events

- `StoreMemberInvited`
- `StoreMemberRoleChanged`
- `StoreMemberRemoved`

## Authorization boundaries

Managing members requires `members.manage`. The owner's membership cannot be removed or demoted except through an ownership transfer. Every policy on store-owned resources calls `verifyStoreMemberHasPermission`.
