```mermaid
---
title: Kobbi core ERD — identity, tenancy, catalogue, carts, and orders (financial and advertising ERDs are in database-erd-financial.md and database-erd-advertising.md)
---
erDiagram
    users {
        uuid id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
    }
    stores {
        uuid id PK
        uuid owner_user_id FK
        string name
        string slug UK
        string publication_status "draft | published"
    }
    store_roles {
        uuid id PK
        uuid store_id FK "null for system roles"
        string name
    }
    store_permissions {
        uuid id PK
        string name UK "products.manage, finance.withdraw, ..."
    }
    store_role_permissions {
        uuid store_role_id PK, FK
        uuid store_permission_id PK, FK
    }
    store_members {
        uuid id PK
        uuid store_id FK
        uuid user_id FK
        uuid store_role_id FK
        string status
    }
    products {
        uuid id PK
        uuid store_id FK
        uuid category_id FK
        uuid brand_id FK
        string name
        string slug "unique per store"
        string status "draft | published | archived"
    }
    product_variants {
        uuid id PK
        uuid store_id FK
        uuid product_id FK
        string sku
        bigint price_minor
        char currency
    }
    inventory_items {
        uuid id PK
        uuid store_id FK
        uuid product_variant_id FK, UK
        integer quantity_on_hand
        integer quantity_reserved
    }
    product_images {
        uuid id PK
        uuid store_id FK
        uuid product_id FK
        uuid media_file_id FK
        integer sort_order
    }
    product_slug_redirects {
        uuid id PK
        uuid store_id FK
        uuid product_id FK
        string old_slug
        string new_slug
    }
    stock_reservations {
        uuid id PK
        uuid store_id FK
        uuid inventory_item_id FK
        string reservation_key
        integer quantity
        string status
        timestamp expires_at
    }
    media_files {
        uuid id PK
        uuid store_id FK
        string purpose
        string visibility
        string status
    }
    stock_movements {
        uuid id PK
        uuid store_id FK
        uuid inventory_item_id FK
        string movement_type
        integer quantity_change
        string reference
    }
    carts {
        uuid id PK
        uuid buyer_user_id FK
        uuid store_id FK
        string status "active | checked_out"
    }
    cart_items {
        uuid id PK
        uuid cart_id FK
        uuid store_id FK "must equal carts.store_id"
        uuid product_variant_id FK
        integer quantity
    }
    orders {
        uuid id PK
        uuid buyer_user_id FK
        uuid store_id FK "exactly one store"
        string status
        bigint total_minor
        char currency
    }
    order_items {
        uuid id PK
        uuid order_id FK
        uuid store_id FK "composite FK with order and product"
        uuid product_variant_id FK
        string product_name_snapshot
        string variant_name_snapshot
        bigint unit_price_minor_snapshot
        integer quantity
    }
    order_receipts {
        uuid id PK
        uuid order_id FK, UK
        string confirmation_method "buyer | fallback_policy | administrator"
        timestamp confirmed_at
    }
    deliveries {
        uuid id PK
        uuid order_id FK
        uuid store_id FK
        string status
    }

    users ||--o{ stores : "owns"
    users ||--o{ store_members : "is member through"
    stores ||--o{ store_members : "has"
    store_roles ||--o{ store_members : "assigned to"
    store_roles ||--o{ store_role_permissions : "grants"
    store_permissions ||--o{ store_role_permissions : "granted by"
    stores ||--o{ products : "sells"
    products ||--|{ product_variants : "has"
    product_variants ||--|| inventory_items : "stocked as"
    products ||--o{ product_images : "shows in order"
    media_files ||--o{ product_images : "attached as"
    products ||--o{ product_slug_redirects : "renamed from"
    inventory_items ||--o{ stock_reservations : "reserved through"
    inventory_items ||--o{ stock_movements : "changed by"
    users ||--o{ carts : "buyer of"
    stores ||--o{ carts : "scopes"
    carts ||--o{ cart_items : "contains"
    product_variants ||--o{ cart_items : "added as"
    users ||--o{ orders : "places"
    stores ||--o{ orders : "receives"
    orders ||--|{ order_items : "contains"
    product_variants ||--o{ order_items : "snapshotted in"
    orders ||--o| order_receipts : "confirmed by"
    orders ||--o{ deliveries : "fulfilled by"
```
