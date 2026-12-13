import { ImageResponse } from "next/og";
import { KobbiLogo } from "@/components/ui/KobbiLogo";
import { loadSocialImage } from "./loadSocialImage";

type SocialImageDetails = {
  title: string;
  description: string;
  imageUrl: string | null;
  imageFit: "contain" | "cover";
};

export async function createSocialImage(details?: SocialImageDetails) {
  const image = details?.imageUrl ? await loadSocialImage(details.imageUrl, details.imageFit) : null;
  return new ImageResponse(
    <div style={{ width: "100%", height: "100%", display: "flex", alignItems: "center", justifyContent: "center", background: "#ffffff", color: "#152b24", padding: 64 }}>
      {details ? (
        <>
          <div style={{ display: "flex", flexDirection: "column", justifyContent: "space-between", width: 510, height: 470, paddingRight: 40 }}>
            <KobbiLogo width={210} height={74} style={{ color: "#0b8a6b" }} />
            <div style={{ display: "flex", flexDirection: "column", gap: 22 }}>
              <div style={{ fontSize: 49, lineHeight: 1.12, fontWeight: 700 }}>{details.title.slice(0, 100)}</div>
              <div style={{ fontSize: 26, lineHeight: 1.3, color: "#51675f" }}>{details.description.slice(0, 120)}</div>
            </div>
            <div style={{ fontSize: 22, color: "#0b8a6b" }}>Discover independent stores</div>
          </div>
          <div style={{ display: "flex", alignItems: "center", justifyContent: "center", width: 500, height: 500, borderRadius: 28, overflow: "hidden", background: "#f1f7f4" }}>
            {image ? <img src={image} width={500} height={500} alt="" /> : <KobbiLogo width={300} height={105} style={{ color: "#0b8a6b" }} />}
          </div>
        </>
      ) : (
        <div style={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 46 }}>
          <KobbiLogo width={540} height={190} style={{ color: "#0b8a6b" }} />
          <div style={{ fontSize: 34, color: "#51675f" }}>Find your next favourite store.</div>
        </div>
      )}
    </div>,
    { width: 1200, height: 630, headers: { "Cache-Control": "public, max-age=300, s-maxage=3600" } },
  );
}
