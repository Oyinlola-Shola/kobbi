import type { SVGProps } from "react";

type IconProps = SVGProps<SVGSVGElement>;

function BaseIcon({ children, ...iconProps }: IconProps) {
  return (
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false" {...iconProps}>
      {children}
    </svg>
  );
}

export function SearchIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></BaseIcon>;
}

export function PackageIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><rect x="4" y="6" width="16" height="14" rx="3" fill="currentColor" stroke="none" /><path d="M8 6V5a4 4 0 0 1 8 0v1" /><path d="M9 11h6" style={{ stroke: "var(--color-surface)" }} /></BaseIcon>;
}

export function CartIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><path d="M3 4h2l2.4 10.2a1.5 1.5 0 0 0 1.5 1.1h8.3a1.5 1.5 0 0 0 1.4-1l2-6.3H6.2" /><circle cx="9.5" cy="19.5" r="1.3" fill="currentColor" /><circle cx="17" cy="19.5" r="1.3" fill="currentColor" /></BaseIcon>;
}

export function HeartIcon({ isFilled = false, ...iconProps }: IconProps & { isFilled?: boolean }) {
  return <BaseIcon {...iconProps}><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z" fill={isFilled ? "currentColor" : "none"} /></BaseIcon>;
}

export function ChevronLeftIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><path d="m15 6-6 6 6 6" /></BaseIcon>;
}

export function ChevronRightIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><path d="m9 6 6 6-6 6" /></BaseIcon>;
}

export function ArrowRightIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><path d="M5 12h14" /><path d="m13 6 6 6-6 6" /></BaseIcon>;
}

export function PauseIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><path d="M9 6v12" /><path d="M15 6v12" /></BaseIcon>;
}

export function PlayIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><path d="M8 5.5v13l10-6.5-10-6.5Z" fill="currentColor" /></BaseIcon>;
}

export function StarIcon(iconProps: IconProps) {
  return <BaseIcon strokeWidth="0" {...iconProps}><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z" fill="currentColor" /></BaseIcon>;
}

export function SunIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></BaseIcon>;
}

export function MoonIcon(iconProps: IconProps) {
  return <BaseIcon {...iconProps}><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5Z" /></BaseIcon>;
}
