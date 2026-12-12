export type KobbiColorPalette = {
  background: string;
  surface: string;
  surfaceMuted: string;
  surfaceRaised: string;
  mediaWell: string;
  text: string;
  mutedText: string;
  subtleText: string;
  border: string;
  brand: string;
  brandContrast: string;
  brandSoft: string;
  strongAction: string;
  strongActionContrast: string;
  danger: string;
  dangerSoft: string;
  rating: string;
  shadow: string;
  overlay: string;
  pastelMint: string;
  pastelPeach: string;
  pastelLavender: string;
  pastelSky: string;
  pastelButter: string;
  pastelRose: string;
};

export const lightColorPalette: KobbiColorPalette = {
  background: '#f7f8f6',
  surface: '#ffffff',
  surfaceMuted: '#f0f3f1',
  surfaceRaised: '#ffffff',
  mediaWell: '#f1f2ef',
  text: '#141917',
  mutedText: '#66706b',
  subtleText: '#9aa39e',
  border: 'rgba(16, 48, 36, 0.08)',
  brand: '#0b8a6b',
  brandContrast: '#ffffff',
  brandSoft: '#e1f4ec',
  strongAction: '#1a1f1d',
  strongActionContrast: '#ffffff',
  danger: '#cf4766',
  dangerSoft: '#fdecef',
  rating: '#f0a92b',
  shadow: '#0b3d2e',
  overlay: 'rgba(10, 20, 16, 0.42)',
  pastelMint: '#e4f5ee',
  pastelPeach: '#fdeee6',
  pastelLavender: '#eeecfb',
  pastelSky: '#e7f1fb',
  pastelButter: '#fdf5df',
  pastelRose: '#fbe9f0',
};

export const darkColorPalette: KobbiColorPalette = {
  background: '#0f1412',
  surface: '#171d1b',
  surfaceMuted: '#1f2724',
  surfaceRaised: '#222b28',
  mediaWell: '#eef0ed',
  text: '#eef3f0',
  mutedText: '#a1aca6',
  subtleText: '#6f7a75',
  border: 'rgba(225, 245, 236, 0.09)',
  brand: '#2fbf91',
  brandContrast: '#04261c',
  brandSoft: '#16362c',
  strongAction: '#eef3f0',
  strongActionContrast: '#111614',
  danger: '#f07891',
  dangerSoft: '#3a1d25',
  rating: '#f6bd4f',
  shadow: '#000000',
  overlay: 'rgba(0, 0, 0, 0.55)',
  pastelMint: '#17302a',
  pastelPeach: '#33241e',
  pastelLavender: '#25233a',
  pastelSky: '#1b2a38',
  pastelButter: '#322d1b',
  pastelRose: '#35202a',
};
