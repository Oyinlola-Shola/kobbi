import type { Metadata } from "next";
import { Inter } from "next/font/google";
import "@/styles/globals.css";
import { colorThemeInitializationScript } from "@/utils/colorTheme";

const interFont = Inter({ subsets: ["latin"], weight: ["400", "500", "600", "700", "800"], variable: "--font-inter", display: "swap" });

export const metadata: Metadata = {
  title: {
    default: "Kobbi",
    template: "%s | Kobbi",
  },
  description: "Discover and buy products from independent stores on the Kobbi marketplace.",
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
