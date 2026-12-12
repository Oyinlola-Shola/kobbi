export type OnboardingIllustrationKind = 'storeFronts' | 'escrowShield' | 'parcelRoute';

export type OnboardingSlide = { key: string; eyebrow: string; title: string; message: string; illustrationKind: OnboardingIllustrationKind };

export const onboardingSlides: OnboardingSlide[] = [
  {
    key: 'discover',
    eyebrow: 'Discover',
    title: 'Shop independent stores in one place',
    message: 'Browse hundreds of local sellers, follow the ones you love, and keep a cart for every store.',
    illustrationKind: 'storeFronts',
  },
  {
    key: 'escrow',
    eyebrow: 'Pay safely',
    title: 'Your money waits until your order arrives',
    message: 'Kobbi holds your payment in escrow. The seller is paid only after you confirm delivery.',
    illustrationKind: 'escrowShield',
  },
  {
    key: 'track',
    eyebrow: 'Track',
    title: 'Follow every order to your door',
    message: 'See each step from paid to delivered, then confirm receipt with one tap to release the payment.',
    illustrationKind: 'parcelRoute',
  },
];
