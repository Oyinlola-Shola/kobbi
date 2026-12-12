```mermaid
sequenceDiagram
    autonumber
    actor Uploader as User
    participant Client as Web or mobile client
    participant Api as Laravel API (media upload controller)
    participant Policy as Policies
    participant Storage as MediaStorageInterface (R2 adapter)
    participant Database as PostgreSQL (media_files)
    participant R2 as Cloudflare R2
    participant Queue as Queue worker

    Uploader->>Client: Choose file (for example a product image)
    Client->>Api: POST /api/v1/media/upload-requests {purpose, owner id, file name, mime type, size}
    Api->>Api: Validate purpose, mime type allow-list, and size limit
    Api->>Policy: Can this user upload for this purpose and owner?
    alt Not allowed
        Policy-->>Client: 403 Forbidden
    else Allowed
        Api->>Api: Build object key, e.g. stores/{storeId}/products/{productId}/{uuid}.webp
        Api->>Database: media_files row (status: pending, visibility: public or private)
        Api->>Storage: createSignedUploadUrl(key, mime type, expiry)
        Storage-->>Api: Short-lived signed PUT URL
        Api-->>Client: {media_file_id, upload_url, headers, expires_at}
    end

    Client->>R2: PUT file directly with signed URL (does not pass through the VPS)
    R2-->>Client: 200

    Client->>Api: POST /api/v1/media/{mediaFileId}/complete
    Api->>Storage: getObjectMetadata(key)
    alt Object missing, size or type mismatch
        Api->>Storage: deleteObject(key)
        Api-->>Client: 422 Upload verification failed
    else Verified
        Api->>Database: media_files status: uploaded, size, checksum
        Api->>Queue: Dispatch media processing job (thumbnails, image optimization) where applicable
        Api-->>Client: 201 MediaFileResource
    end

    alt Public media (product images, store logos, store covers)
        Client->>R2: GET via public media domain (Cloudflare cached)
    else Private media (verification documents, delivery evidence)
        Client->>Api: GET /api/v1/media/{mediaFileId}/access
        Api->>Policy: Authorize viewer (owner, store member, or administrator)
        Api->>Storage: createSignedDownloadUrl(key, short expiry)
        Api-->>Client: Short-lived signed GET URL
    end
```
