# Deliveries service

## Responsibility

Delivery records for orders: dispatch, tracking events, and delivery completion with optional evidence stored privately in R2.

## Data ownership

`deliveries`, and `delivery_events` (through DeliveryTracking)

## Commands

- `dispatchOrderDelivery`
- `recordDeliveryTrackingEvent`
- `recordOrderDelivered`

## Queries

- `getOrderDeliveryTracking` (buyer)
- `getStoreDeliveries`

## Dependencies

Orders, Shipping, DeliveryTracking, media storage.

## Events

- `OrderDispatched`
- `OrderDelivered`

## Authorization boundaries

Store commands need `deliveries.manage` in the order's store. Buyers can read tracking only for their own orders. Delivery recorded by the seller does not release escrow.
