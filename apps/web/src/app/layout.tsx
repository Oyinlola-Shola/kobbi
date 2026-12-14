import type { Metadata } from "next";
import { Inter } from "next/font/google";
import "@/styles/globals.css";
import { marketplaceDescription, siteUrl } from "@/features/seo/metadata";
import { colorThemeInitializationScript } from "@/constants/colorTheme";
import { readSiteOrigin } from "@/config/siteConfiguration";

const interFont = Inter({ subsets: ["latin"], weight: ["400", "500", "600", "700", "800"], variable: "--font-inter", display: "swap" });

export const metadata: Metadata = {
  metadataBase: new URL(readSiteOrigin()),
  title: {
    default: "Kobbi | Discover independent stores",
    template: "%s | Kobbi",
  },
  description: marketplaceDescription,
  openGraph: {
    type: "website",
    siteName: "Kobbi",
    title: "Kobbi | Discover independent stores",
    description: marketplaceDescription,
    url: siteUrl("/"),
    images: [{ url: siteUrl("/opengraph-image"), width: 1200, height: 630, alt: "Kobbi — find your next favourite store" }],
  },
  twitter: { card: "summary_large_image", title: "Kobbi | Discover independent stores", description: marketplaceDescription, images: [siteUrl("/opengraph-image")] },
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="en" className={interFont.variable} suppressHydrationWarning>
      <head>
        <script dangerouslySetInnerHTML={{ __html: colorThemeInitializationScript }} />
      </head>
      <body>{children}</body>
    </html>
  );
}
