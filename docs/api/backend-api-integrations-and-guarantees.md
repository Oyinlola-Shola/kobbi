# Platform integrations, later APIs and guarantees

## Platform integrations and later SaaS APIs

| Method | Path | Requirement |
| --- | --- | --- |
| GET | `/catalogue/categories`, `/catalogue/brands`, `/catalogue/attributes` | Public active category/brand catalogue and attribute definitions |
| POST | `/webhooks/payments/bachs` | Verify signature/raw body, deduplicate, persist, process asynchronously |
| POST | `/media/uploads` | Authorize a signed R2 upload with purpose, owner and MIME type; request size bounds are rechecked at completion |
| POST | `/media/uploads/{mediaFileId}/completion` | Verify object key, MIME type and size before completing and attaching store covers |
| GET | `/media/{mediaFileId}/access` | Issue private signed download URLs to the uploader, an active owning-store owner, or a reviewer with permission for submitted verification evidence |
| DELETE | `/stores/{storeId}/media/{mediaFileId}` | Owner-only removal of unattached public store media; temporary upload keys remain until their grant expires |
| GET, POST, PATCH | `/stores/{storeId}/products/drafts` | Owner-scoped draft listing, creation, minor-unit price updates, stock adjustment and ordered image replacement |
| POST | `/stores/{storeId}/products/drafts/{productId}/variants` | Add a same-currency variant and its inventory to an owned draft |
| PATCH, DELETE | `/stores/{storeId}/products/drafts/{productId}/variants/{variantId}` | Update or archive an owned draft variant while retaining archived rows |
| GET, POST | `/stores/{storeId}/collections` | List or create owner-scoped draft collections with ordered same-store products |
| PATCH | `/stores/{storeId}/collections/{collectionId}` | Update draft collection details and ordered membership |
| POST | `/stores/{storeId}/collections/{collectionId}/publish`, `/unpublish` | Owner-authorized collection publication; all included products must be published |
| GET | `/stores/{storeSlug}/products` | Public product summaries for eligible stores, with active variant availability but no exact stock values |
| POST | `/stores/{storeId}/variants/{variantId}/inventory/adjustments` | Owner-authorized stock delta with reserved-quantity checks and an append-only movement record |
| GET | `/stores/{storeId}/inventory` | Cursor-paginated active store-owner read of exact on-hand, reserved and available quantities; public reads expose no exact stock |
| GET, POST | `/stores/{storeId}/advertising/campaigns` | Later: funded, moderated campaigns |
| GET | `/stores/{storeId}/analytics` | Later: backend aggregates |
| GET | `/store-plans` | Later: only after subscription product approval |
| GET, POST | `/stores/{storeId}/subscription` | Later: server-enforced plan entitlements |
| GET | `/stores/{storeId}/subscription/invoices` | Later: billing history |
| POST | `/stores/{storeId}/subscription/cancellation` | Later: explicit billing lifecycle |
| GET, POST | `/stores/{storeId}/domains` | Later: domain verification/configuration |

These are Kobbi routes, not proposed BACHs provider endpoints.
Use only official BACHs Connect documentation for provider integration.
Direct charges, manual payouts, fee recovery and escrow stay backend-owned.

## Required response and operation guarantees

- Typed request/response contracts are shared by web and mobile. Wrap data in
  `{ data }`; include pagination metadata for lists and dashboard sections.
- Dashboard responses carry permitted sections/actions and server-calculated
  totals. Never derive ownership, financial balances or eligibility on a client.
- Money uses `{ amountMinor, currency }`. Do not mix currencies in aggregates.
- Distinguish loaded-empty, unavailable endpoint, 401, 403, cross-store 404,
  validation 422, state conflict 409, rate limit 429 and retryable server errors.
- Require idempotency keys for checkout, payment initialization, receipt
  processing, withdrawals, refunds and other consequential financial commands.
  Same-key replay, payload matching, retention and provider uncertainty follow
  the [idempotency architecture](../architecture/idempotency-architecture.md).
- Concurrency-safe stock reservation, validated order transitions, verified
  payment events and immutable balanced ledger entries precede launch.
- Dashboard mock adapters must remain explicitly labelled demo data. API
  failures must not silently switch privileged screens back to mock responses.
- Add route/policy tests alongside Laravel commands/queries and repositories,
  including buyer ownership, cross-store isolation and platform admin denial.

Start with catalogue reads, current-user stores, dashboard reads and one
complete checkout/fulfilment/escrow lifecycle. The rest of this inventory is
not a requirement to implement every module before testing that vertical slice.
