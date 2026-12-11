import type { SVGProps } from "react";

type KobbiLogoProps = SVGProps<SVGSVGElement> & {
  title?: string;
};

export function KobbiLogo({ title, ...svgProps }: KobbiLogoProps) {
  return (
    <svg
      viewBox="0 4 246 84"
      fill="none"
      stroke="currentColor"
      strokeWidth="13"
      strokeLinecap="round"
      strokeLinejoin="round"
      role={title ? "img" : undefined}
      aria-hidden={title ? undefined : true}
      focusable="false"
      {...svgProps}
    >
      {title ? <title>{title}</title> : null}
      <path d="M10 12v68" />
      <path d="M12 64 42 40" />
      <path d="M24 56 44 80" />
      <path d="M96.19 48.5A21 21 0 1 1 78 38" />
      <path d="M116 12v68" />
      <circle cx="137" cy="59" r="21" />
      <path d="M176 12v68" />
      <circle cx="197" cy="59" r="21" />
      <path d="M236 42v38" />
      <circle cx="236" cy="16" r="7.5" fill="currentColor" stroke="none" />
    </svg>
  );
}
