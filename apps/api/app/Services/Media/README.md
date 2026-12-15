# Media service

## Responsibility

Issue purpose-scoped upload grants, verify uploaded object metadata, move objects to immutable final keys, and enforce visibility when issuing downloads.

## Commands and queries

- `requestMediaUpload` authorizes the user/store owner and records a server-generated object key before signing the temporary key.
- `completeMediaUpload` verifies temporary and promoted object metadata and attaches store covers idempotently. Product and future message attachment repositories use `MediaFileRepositoryInterface::findAttachableMediaFiles` to accept only completed media owned by the expected user or store, with the requested purpose and visibility.
- `removeStoreMedia` marks an unattached public store image for deletion before removing its final R2 object.
- `cleanupExpiredMediaUploads` removes expired temporary objects, failed final objects, and deleting media records after their signed upload URL has expired.
- `getPrivateMediaAccess` signs downloads only for an uploader's user-owned file or an active owner of the file's store.

## Authorization boundaries

Verification, support, and message purposes use the private disk. The public store-media removal route only accepts an active store owner and rejects media still attached as a store cover or product image. Store owners submit completed private verification uploads through the evidence endpoint. Review queue and decision operations require `stores.verification.review`; only a superadmin can grant that permission, with an audit record. Signed private access is limited to the uploader, active store owner, or an authorized verification reviewer for evidence attached to a submission.
