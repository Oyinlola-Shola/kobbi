import type { MetadataRoute } from "next";
import { siteUrl } from "@/features/seo/metadata";

export default function robots(): MetadataRoute.Robots {
  return {
    rules: { userAgent: "*", allow: "/", disallow: ["/account/", "/admin/", "/seller/", "/sign-in", "/sign-up", "/cart"] },
    sitemap: siteUrl("/sitemap.xml"),
  };
}
