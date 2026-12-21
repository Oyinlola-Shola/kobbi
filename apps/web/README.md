# Kobbi web

The Next.js 16.5.1 (App Router, TypeScript) web application for the Kobbi marketplace, buyer dashboard, seller dashboard, and administration.

```bash
cp .env.example .env.local
pnpm --filter @kobbi/web dev
```

Rules: [`AGENTS.md`](AGENTS.md). Architecture: [`../../docs/architecture/frontend-architecture.md`](../../docs/architecture/frontend-architecture.md).

## Search and link previews

Set `NEXT_PUBLIC_KOBBI_SITE_ORIGIN` at build time to the public site's absolute HTTP(S) origin, without a path or trailing query. Use the same origin at runtime; `http://localhost:3000` is for local development only. Production must use the real public HTTPS origin, not localhost or the CI placeholder `https://kobbi.test`. The site and catalogue image URLs must be publicly reachable by search and social crawlers. Localhost links cannot produce public WhatsApp, Slack or social previews.

The favicon uses the same clean, rounded lowercase letter treatment as the Kobbi wordmark, with a transparent background and no decorative badge. `icon.svg` is its source; `favicon.ico` contains 16, 32 and 48 pixel versions, and `apple-icon.png` is the 180 pixel touch icon.

The marketplace preview is generated at `/opengraph-image`. Stores and products have their own 1200×630 PNG previews at their page's `/opengraph-image`, showing the actual catalogue photo and name; product previews also display the returned price. Store previews automatically load the requested store's name, tagline and cover photo through the catalogue adapter. New stores need no predefined names, generated files or manual template edits. Category previews use their catalogue images. Metadata includes canonical URLs and Open Graph/Twitter tags. Social platforms cache previews, and search engines decide when and whether to show thumbnails.

Generated social images use the image renderer's HTML image element, not Next's browser image optimizer; the lint exception is restricted to this renderer. Store JSON-LD identifies the online store. Product JSON-LD uses returned photos, price, currency, availability, seller and ratings, without invented shipping or return policies.

Social photos are decoded to PNG with Sharp because the SVG-based renderer cannot reliably display WebP. Fetches have time, redirect, file-size and pixel limits and use configured HTTPS image hosts. Missing photos show the Kobbi mark; failed photo requests surface errors rather than returning a blank success. Previews use currency codes to avoid unsupported currency-symbol glyphs.

`/sitemap.xml` includes the complete mock store/product/category registry, not trending previews. API mode requires the documented public `/discovery/index` endpoint and fails explicitly for invalid responses. Introduce sitemap sharding before exceeding 50,000 URLs. `/robots.txt` publishes the sitemap and discourages crawling private workspace URLs; it is not an authorization mechanism.

## Deployment origins

Set `NEXT_PUBLIC_KOBBI_SITE_ORIGIN` to the canonical HTTPS origin for production. Vercel previews can use the deployment URL automatically when this variable is unset. Set `NEXT_PUBLIC_KOBBI_API_ORIGIN` to the API origin when using real API authentication or catalogue data.
