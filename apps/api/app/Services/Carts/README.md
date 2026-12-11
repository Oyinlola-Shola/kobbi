# Carts service

## Responsibility

Store-specific shopping carts. A buyer has at most one active cart per store and may hold carts from many stores at once.

## Data ownership

`carts` (and CartItems owns `cart_items`)

## Commands

- `addProductToStoreCart`
- `updateCartItemQuantity`
- `removeCartItem`
- `clearStoreCart`

## Queries

- `getBuyerStoreCarts`
- `getStoreCart`

## Dependencies

ProductVariants (the store of a variant), CartItems.

## Events

- none required initially

## Authorization boundaries

Only the buyer who owns a cart can read or change it. `addProductToStoreCart` routes each product to the cart of the product's store, so a cart never mixes stores.
