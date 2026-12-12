```mermaid
flowchart TB
    subgraph Browsing["Buyer browses the global marketplace"]
        Buyer(["Buyer (User)"])
        StoreAlphaProducts["Alpha Fashion products"]
        StoreBetaProducts["Beta Electronics products"]
        StoreGammaProducts["Gamma Home products"]
    end

    subgraph StoreCarts["Store-specific carts (Carts service) — one active cart per buyer per store"]
        CartAlpha["Cart A<br/>store_id = Alpha<br/>2 items"]
        CartBeta["Cart B<br/>store_id = Beta<br/>1 item"]
        CartGamma["Cart C<br/>store_id = Gamma<br/>3 items"]
        AddToCartRule{"addProductToStoreCart()<br/>product.store_id == cart.store_id?"}
    end

    Buyer --> StoreAlphaProducts
    Buyer --> StoreBetaProducts
    Buyer --> StoreGammaProducts
    StoreAlphaProducts -- "add to cart" --> AddToCartRule
    StoreBetaProducts -- "add to cart" --> AddToCartRule
    StoreGammaProducts -- "add to cart" --> AddToCartRule
    AddToCartRule -- "routed to Alpha cart" --> CartAlpha
    AddToCartRule -- "routed to Beta cart" --> CartBeta
    AddToCartRule -- "routed to Gamma cart" --> CartGamma

    CartAlpha -- "Buyer selects ONE cart to check out" --> CheckoutRequest

    subgraph Checkout["Checkouts service — authoritative backend validation"]
        CheckoutRequest["POST /api/v1/checkout<br/>cart_id · delivery option · Idempotency-Key"]
        CartOwnership{"Cart belongs to<br/>authenticated buyer?"}
        StoreConsistency{"Every cart item and product<br/>has the SAME store_id<br/>as the cart?"}
        StoreActive{"Store active and<br/>able to sell?"}
        InventoryCheck{"Stock available for<br/>every variant? (row locks)"}
        PriceRecalculation["recalculateCheckoutPrices()<br/>current prices · active discounts · coupons<br/>integer minor units"]
        DeliveryValidation{"Delivery option offered<br/>by this store for this address?"}
        CreateOrder["createOrderForSingleStore()<br/>orders.store_id = Alpha<br/>order_items snapshot name, variant, unit price"]
        ReserveStock["Reserve stock<br/>StockMovements: reserved"]
        InitializePayment["initializeOrderPayment()<br/>via PaymentProviderInterface"]
    end

    subgraph Rejections["Rejected — no order is created"]
        RejectForbidden["403 Forbidden<br/>not the buyer's cart"]
        RejectMixedStore["422 MIXED_STORE_CHECKOUT_REJECTED<br/>a checkout may contain products<br/>from exactly one store"]
        RejectStore["422 STORE_UNAVAILABLE"]
        RejectStock["409 INSUFFICIENT_STOCK"]
        RejectDelivery["422 DELIVERY_OPTION_UNAVAILABLE"]
    end

    CheckoutRequest --> CartOwnership
    CartOwnership -- "no" --> RejectForbidden
    CartOwnership -- "yes" --> StoreConsistency
    StoreConsistency -- "no: mixed stores detected" --> RejectMixedStore
    StoreConsistency -- "yes: single store" --> StoreActive
    StoreActive -- "no" --> RejectStore
    StoreActive -- "yes" --> InventoryCheck
    InventoryCheck -- "no" --> RejectStock
    InventoryCheck -- "yes" --> PriceRecalculation
    PriceRecalculation --> DeliveryValidation
    DeliveryValidation -- "no" --> RejectDelivery
    DeliveryValidation -- "yes" --> CreateOrder
    CreateOrder --> ReserveStock --> InitializePayment

    CartBeta -. "remains untouched;<br/>checked out separately later" .-> CartBeta
    CartGamma -. "remains untouched;<br/>checked out separately later" .-> CartGamma

    subgraph DatabaseGuarantee["Database guarantee"]
        CompositeForeignKey["order_items (order_id, store_id) → orders (id, store_id)<br/>order_items (product_id, store_id) → products (id, store_id)<br/>an order item cannot reference another store's product"]
    end
    CreateOrder -.-> CompositeForeignKey
```
