import type { SVGProps } from "react";

type IconProps = SVGProps<SVGSVGElement> & { size?: number };

function OutlineIcon({ size = 20, children, ...iconProps }: IconProps) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false" {...iconProps}>
      {children}
    </svg>
  );
}

function FilledIcon({ size = 20, children, ...iconProps }: IconProps) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false" {...iconProps}>
      {children}
    </svg>
  );
}

export const SearchIcon = (props: IconProps) => <OutlineIcon {...props}><circle cx="11" cy="11" r="7" /><path d="m20 20-3.6-3.6" /></OutlineIcon>;
export const HamburgerIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M4 6h16M4 12h16M4 18h16" /></OutlineIcon>;
export const CloseIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M6 6l12 12M18 6 6 18" /></OutlineIcon>;
export const ChevronLeftIcon = (props: IconProps) => <OutlineIcon strokeWidth="2.4" {...props}><path d="m14.5 6-6 6 6 6" /></OutlineIcon>;
export const ChevronRightIcon = (props: IconProps) => <OutlineIcon strokeWidth="2.4" {...props}><path d="m9.5 6 6 6-6 6" /></OutlineIcon>;
export const ChevronDownIcon = (props: IconProps) => <OutlineIcon strokeWidth="2.4" {...props}><path d="m6 9.5 6 6 6-6" /></OutlineIcon>;
export const ArrowRightIcon = (props: IconProps) => <OutlineIcon strokeWidth="2.4" {...props}><path d="M4.5 12h15M13 5.5l6.5 6.5-6.5 6.5" /></OutlineIcon>;
export const MinusIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M5 12h14" /></OutlineIcon>;
export const PlusIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M12 5v14M5 12h14" /></OutlineIcon>;
export const CheckCircleIcon = (props: IconProps) => <OutlineIcon {...props}><circle cx="12" cy="12" r="9" /><path d="m8 12.5 2.8 2.8L16.5 9.5" /></OutlineIcon>;
export const ShareIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M12 15V3.5M7.5 8 12 3.5 16.5 8M5 12v6.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V12" /></OutlineIcon>;
export const LinkIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M10 14a4 4 0 0 0 5.7 0l3.2-3.2a4 4 0 0 0-5.7-5.7L12 6.3M14 10a4 4 0 0 0-5.7 0l-3.2 3.2a4 4 0 0 0 5.7 5.7l1.2-1.2" /></OutlineIcon>;
export const SlidersIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M4 7h9M17 7h3M4 17h3M11 17h9" /><circle cx="15" cy="7" r="2" /><circle cx="9" cy="17" r="2" /></OutlineIcon>;
export const InformationIcon = (props: IconProps) => <OutlineIcon {...props}><circle cx="12" cy="12" r="9" /><path d="M12 11v5M12 7.5v.5" /></OutlineIcon>;
export const ThumbUpIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M7 10v10H4V10h3Zm0 0 4-7a2.2 2.2 0 0 1 2.5 2.6L13 9h5.4a2 2 0 0 1 2 2.4l-1.5 7A2 2 0 0 1 17 20H7" /></OutlineIcon>;
export const ThumbDownIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M17 14V4h3v10h-3Zm0 0-4 7a2.2 2.2 0 0 1-2.5-2.6L11 15H5.6a2 2 0 0 1-2-2.4l1.5-7A2 2 0 0 1 7 4h10" /></OutlineIcon>;
export const SunIcon = (props: IconProps) => <OutlineIcon {...props}><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></OutlineIcon>;
export const MoonIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5Z" /></OutlineIcon>;
export const HeartIcon = (props: IconProps) => <OutlineIcon {...props}><path d="M12 20s-7.5-4.6-7.5-10.3A4.2 4.2 0 0 1 12 7.2a4.2 4.2 0 0 1 7.5 2.5C19.5 15.4 12 20 12 20Z" /></OutlineIcon>;
export const HeartFilledIcon = (props: IconProps) => <FilledIcon {...props}><path d="M12 20s-7.5-4.6-7.5-10.3A4.2 4.2 0 0 1 12 7.2a4.2 4.2 0 0 1 7.5 2.5C19.5 15.4 12 20 12 20Z" /></FilledIcon>;
export const StarIcon = (props: IconProps) => <FilledIcon {...props}><path d="m12 2.8 2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3-4.6-4.4 6.3-.9L12 2.8Z" /></FilledIcon>;
export const PauseIcon = (props: IconProps) => <FilledIcon {...props}><rect x="6.5" y="5" width="3.5" height="14" rx="1" /><rect x="14" y="5" width="3.5" height="14" rx="1" /></FilledIcon>;
export const PlayIcon = (props: IconProps) => <FilledIcon {...props}><path d="M8 5.2v13.6a1 1 0 0 0 1.5.9l10.4-6.8a1 1 0 0 0 0-1.7L9.5 4.3A1 1 0 0 0 8 5.2Z" /></FilledIcon>;
export const MoreIcon = (props: IconProps) => <FilledIcon {...props}><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></FilledIcon>;
export const OrderFilledIcon = (props: IconProps) => <FilledIcon {...props}><path d="M8 6V5a4 4 0 0 1 8 0v1h1.5A2.5 2.5 0 0 1 20 8.5v9a3.5 3.5 0 0 1-3.5 3.5h-9A3.5 3.5 0 0 1 4 17.5v-9A2.5 2.5 0 0 1 6.5 6H8Zm2 0h4V5a2 2 0 1 0-4 0v1Zm-1 5.5a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2H9Z" /></FilledIcon>;
export const CartFilledIcon = (props: IconProps) => <FilledIcon {...props}><path d="M2.5 3.5A1 1 0 0 1 3.5 2.5h1.7a1.5 1.5 0 0 1 1.46 1.15L7 5h13a1 1 0 0 1 .97 1.24l-1.7 6.9A2.5 2.5 0 0 1 16.84 15H8.9a2.5 2.5 0 0 1-2.43-1.9L4.9 4.5H3.5a1 1 0 0 1-1-1Z" /><circle cx="9.5" cy="19.5" r="2" /><circle cx="16.5" cy="19.5" r="2" /></FilledIcon>;
