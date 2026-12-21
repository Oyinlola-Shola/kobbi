# Media upload flow

```mermaid
sequenceDiagram
    autonumber
    actor Uploader as Store member
    participant Client as Web or mobile client
    participant Api as Laravel API
    participant Policy as Store permission policy
    participant Database as PostgreSQL media_files
    participant Storage as MediaStorageInterface
    participant R2 as Cloudflare R2

    Uploader->>Client: Choose a product image
    Client->>Api: POST /api/v1/stores/{storeId}/media/uploads
    Api->>Policy: Check products.manage for this store
    Api->>Api: Validate JPEG, PNG or WebP and maximum 8 MiB
    Api->>Database: Create pending media record and server-generated object key
    Api->>Storage: Create signed upload URL
    Storage-->>Client: Signed URL, required headers and expiry
    Client->>R2: PUT image bytes directly
    Client->>Api: POST /api/v1/stores/{storeId}/media/uploads/{mediaFileId}/completion
    Api->>Policy: Recheck products.manage for this store
    Api->>Storage: Read object size and detect content type
    alt Object missing or metadata mismatches
        Api->>Storage: Delete invalid object
        Api->>Database: Mark upload failed
        Api-->>Client: 422 MEDIA_UPLOAD_VERIFICATION_FAILED
    else Verified
        Api->>Database: Mark upload complete
        Api-->>Client: 201 MediaFileResource
    end
```

The current API verifies object size and content type before marking the media
record uploaded. It does not yet attach the media to a product, fully decode or
transform the image, or issue private-media access URLs. See the
[Media service](../../apps/api/app/Services/Media/README.md) for implementation
limits.
