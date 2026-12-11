# Users service

## Responsibility

Owns the single Kobbi User account. A User is a buyer and, through store ownership or membership, a seller. There is no separate seller or customer model.

## Data ownership

`users`

## Commands

- `createUser` (implemented)
- `updateUser` (implemented)
- `deleteUser` (implemented; must gain checks for owned stores, open orders, and wallet balances before it is exposed)

## Queries

- `getUser` (implemented)
- `getUsers` (implemented, administration only)
- `getUserByEmail` (implemented)

## Dependencies

`UserRepositoryInterface` → `EloquentUserRepository`.

## Events

- `UserRegistered` (planned): sends a verification email and creates default preferences

## Authorization boundaries

A User may read and update only their own account. Listing users requires platform administration permission.
