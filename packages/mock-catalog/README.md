# @kobbi/mock-catalog

Mock catalogue data and mock query functions shared by the web app and the mobile app until the discovery, catalogue, store, and cart API endpoints exist. Every function returns the shapes defined in `@kobbi/api-contracts`, so screens can switch to the real API without changing their props.

Product data is generated from the free dummyjson catalogue. Product slugs are unique per store; when a store has two products with the same name, the second gets a `-2` suffix.
