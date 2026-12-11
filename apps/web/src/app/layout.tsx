import type { Metadata } from "next";
import "@/styles/globals.css";
import { colorThemeInitializationScript } from "@/utils/colorTheme";

export const metadata: Metadata = {
  title: {
    default: "Kobbi",
    template: "%s | Kobbi",
  },
  description: "Discover and buy products from independent stores on the Kobbi marketplace.",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="en" suppressHydrationWarning>
      <head>
        <script dangerouslySetInnerHTML={{ __html: colorThemeInitializationScript }} />
      </head>
      <body>{children}</body>
    </html>
  );
}
