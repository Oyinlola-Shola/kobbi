```mermaid
sequenceDiagram
    autonumber
    actor Member as User (store member)
    participant Client as Web or mobile client
    participant Auth as Auth service (Sanctum)
    participant Middleware as Middlewares (auth:sanctum, throttle, store context)
    participant Controller as Controllers/Api/V1 (StoreProductController)
    participant Policy as Policies (ProductPolicy)
    participant StoreMembers as StoreMembers service
    participant Database as PostgreSQL
    participant Command as Products service (UpdateProductCommand)

    Member->>Client: Sign in
    Client->>Auth: POST /api/v1/auth/login (email, password, Turnstile token)
    Auth->>Database: Verify credentials (hashed password)
    alt Invalid credentials or rate limited
        Auth-->>Client: 401 or 429
    else Valid
        Auth-->>Client: Sanctum token (mobile) or session cookie (web, SPA mode)
    end

    Member->>Client: Edit a product in store S
    Client->>Middleware: PATCH /api/v1/stores/{storeId}/products/{productId}
    Middleware->>Middleware: Identify user from token or session
    alt Not authenticated
        Middleware-->>Client: 401 Unauthenticated
    end
    Middleware->>Controller: Authenticated request with storeId

    Controller->>Database: Load product scoped by store_id = storeId (repository)
    alt Product not in store S (IDOR attempt)
        Controller-->>Client: 404 Not Found (does not reveal other stores' data)
    end
    Controller->>Policy: authorize('update', product)
    Policy->>StoreMembers: verifyStoreMemberHasPermission(user, store S, "products.manage")
    StoreMembers->>Database: store_members for (user, store S) with role permissions
    alt Not a member of store S
        StoreMembers-->>Policy: false
        Policy-->>Client: 403 Forbidden
    else Member without products.manage
        StoreMembers-->>Policy: false
        Policy-->>Client: 403 Forbidden
    else Member with products.manage (or store owner)
        StoreMembers-->>Policy: true
        Policy-->>Controller: allowed
        Controller->>Command: updateProduct(UpdateProductData DTO)
        Command->>Database: Update within store_id scope · audit log
        Command-->>Controller: Updated product
        Controller-->>Client: 200 ProductResource
    end

    Note over Policy, StoreMembers: Membership in store S grants nothing in any other store. Platform administrators are authorized through separate administrative permissions.
```
