```mermaid
---
title: Kobbi advertising ERD — campaigns, placements, impressions, clicks, conversions, and billing
---
erDiagram
    stores {
        uuid id PK
    }
    products {
        uuid id PK
        uuid store_id FK
    }
    orders {
        uuid id PK
        uuid store_id FK
    }
    advertising_campaigns {
        uuid id PK
        uuid store_id FK
        uuid created_by_user_id FK
        string promoted_entity_type "store | product"
        uuid promoted_product_id FK "nullable; must belong to store_id"
        string objective
        bigint budget_minor
        bigint spent_minor
        timestamp starts_at
        timestamp ends_at
        string status "draft | awaiting_payment | pending_moderation | approved | active | paused | exhausted | expired | rejected"
    }
    advertising_placements {
        uuid id PK
        string code UK "homepage | discovery_feed | category | search_results | store_discovery | recommendations"
        string supported_clients "web, mobile"
    }
    advertising_campaign_placements {
        uuid advertising_campaign_id PK, FK
        uuid advertising_placement_id PK, FK
    }
    advertising_impressions {
        uuid id PK
        uuid advertising_campaign_id FK
        uuid advertising_placement_id FK
        string deduplication_key UK
        timestamp occurred_at
    }
    advertising_clicks {
        uuid id PK
        uuid advertising_campaign_id FK
        uuid advertising_impression_id FK
        string deduplication_key UK
        timestamp occurred_at
    }
    advertising_conversions {
        uuid id PK
        uuid advertising_click_id FK
        uuid order_id FK, UK
        bigint attributed_amount_minor
    }
    advertising_billing_records {
        uuid id PK
        uuid advertising_campaign_id FK
        uuid ledger_transaction_id FK
        bigint amount_minor
        date billing_period
    }

    stores ||--o{ advertising_campaigns : "owns"
    products ||--o{ advertising_campaigns : "promoted by"
    advertising_campaigns ||--|{ advertising_campaign_placements : "targets"
    advertising_placements ||--o{ advertising_campaign_placements : "used by"
    advertising_campaigns ||--o{ advertising_impressions : "served as"
    advertising_placements ||--o{ advertising_impressions : "shown in"
    advertising_impressions ||--o{ advertising_clicks : "clicked as"
    advertising_clicks ||--o| advertising_conversions : "converted as"
    orders ||--o| advertising_conversions : "attributed to"
    advertising_campaigns ||--o{ advertising_billing_records : "billed through"
```
