# Stores service

`createStore` creates a draft store and active owner membership atomically.
The owner comes from the authenticated user. `listOwnedStores` returns stores
with an active owner membership for that user.

`getPublicStore` reads the public profile, cover, appearance defaults and
published collections for an eligible store. Public product reads use the
catalogue repository. Hosted onboarding and verification evidence are handled
by StoreVerification.

Store settings, staff membership management and selling activation are not
registered. Creating a store does not authorize payments. See the
[API inventory](../../../../../docs/api/backend-api-inventory.md).
