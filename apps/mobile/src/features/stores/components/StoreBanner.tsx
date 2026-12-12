import type { StoreProfile } from '@kobbi/api-contracts';
import type { StoreThemeStyle } from '../api/storeThemeStyle';
import { CenteredStoreBanner, FullBleedStoreBanner, StackedStoreBanner } from './StoreBannerImageLayouts';
import { PlainStoreBanner, SplitStoreBanner } from './StoreBannerTextLayouts';

export function StoreBanner({ store, themeStyle }: { store: StoreProfile; themeStyle: StoreThemeStyle }) {
  switch (themeStyle.template.bannerLayout) {
    case 'centered':
      return <CenteredStoreBanner store={store} themeStyle={themeStyle} />;
    case 'split':
      return <SplitStoreBanner store={store} themeStyle={themeStyle} />;
    case 'fullBleed':
      return <FullBleedStoreBanner store={store} themeStyle={themeStyle} />;
    case 'plain':
      return <PlainStoreBanner store={store} themeStyle={themeStyle} />;
    case 'stacked':
      return <StackedStoreBanner store={store} themeStyle={themeStyle} />;
  }
}
