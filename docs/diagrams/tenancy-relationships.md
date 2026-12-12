```mermaid
flowchart LR
    subgraph Identity["Identity: one User account for every role"]
        UserAda["User: Ada<br/>buyer and seller"]
        UserBayo["User: Bayo<br/>buyer and store member"]
        UserChi["User: Chi<br/>buyer only"]
    end

    subgraph Ownership["Store ownership (stores.owner_user_id)"]
        StoreAlpha["Store: Alpha Fashion"]
        StoreBeta["Store: Beta Electronics"]
    end

    subgraph Membership["Store membership (store_members)"]
        MemberAdaAlpha["Ada → Alpha<br/>role: owner"]
        MemberAdaBeta["Ada → Beta<br/>role: owner"]
        MemberBayoAlpha["Bayo → Alpha<br/>role: inventory manager"]
        MemberBayoBeta["Bayo → Beta<br/>role: order manager"]
    end

    subgraph RolesPermissions["Store roles and permissions"]
        RoleOwner["store_roles: owner<br/>all store permissions"]
        RoleInventory["store_roles: inventory manager<br/>products.manage · inventory.manage"]
        RoleOrders["store_roles: order manager<br/>orders.view · deliveries.manage"]
        PermissionCheck{{"verifyStoreMemberHasPermission()<br/>checked on every protected operation"}}
    end

    subgraph PrivateAlpha["Private store data: Alpha (store_id = Alpha)"]
        AlphaInventory["Inventory and stock movements"]
        AlphaOrders["Store orders"]
        AlphaWallet["Store wallet<br/>locked · withdrawable"]
        AlphaVirtualAccount["Store virtual account"]
        AlphaCampaigns["Advertising campaigns"]
        AlphaSettings["Store settings"]
    end

    subgraph PrivateBeta["Private store data: Beta (store_id = Beta)"]
        BetaInventory["Inventory and stock movements"]
        BetaOrders["Store orders"]
        BetaWallet["Store wallet<br/>locked · withdrawable"]
        BetaVirtualAccount["Store virtual account"]
    end

    subgraph PublicMarketplace["Public marketplace data (read-only to buyers)"]
        PublicStoreProfiles["Published store profiles<br/>name · logo · cover · rating · verification"]
        PublicProducts["Published products<br/>price · discount · availability flag · store identity"]
    end

    UserAda -- "owns" --> StoreAlpha
    UserAda -- "owns" --> StoreBeta
    UserAda --> MemberAdaAlpha
    UserAda --> MemberAdaBeta
    UserBayo --> MemberBayoAlpha
    UserBayo --> MemberBayoBeta
    MemberAdaAlpha --> StoreAlpha
    MemberBayoAlpha --> StoreAlpha
    MemberAdaBeta --> StoreBeta
    MemberBayoBeta --> StoreBeta

    MemberAdaAlpha -.-> RoleOwner
    MemberAdaBeta -.-> RoleOwner
    MemberBayoAlpha -.-> RoleInventory
    MemberBayoBeta -.-> RoleOrders
    RoleOwner --> PermissionCheck
    RoleInventory --> PermissionCheck
    RoleOrders --> PermissionCheck

    PermissionCheck -- "allowed for Alpha members only" --> PrivateAlpha
    PermissionCheck -- "allowed for Beta members only" --> PrivateBeta

    StoreAlpha -- "publishes" --> PublicStoreProfiles
    StoreBeta -- "publishes" --> PublicStoreProfiles
    StoreAlpha -- "publishes" --> PublicProducts
    StoreBeta -- "publishes" --> PublicProducts

    UserChi -- "browses and buys" --> PublicMarketplace
    UserAda -- "can also buy from any store" --> PublicMarketplace
    UserChi -. "rejected: not a member" .-x PrivateAlpha
    MemberBayoAlpha -. "rejected: no wallet permission" .-x AlphaWallet
```
