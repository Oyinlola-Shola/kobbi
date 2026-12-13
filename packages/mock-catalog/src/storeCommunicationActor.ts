import type { CommunicationActor } from '@kobbi/api-contracts';
import { demoCommunicationActors } from './communicationSeed';
import { mockLoginAccounts } from './mockLoginAccounts';
import { findMockStore } from './storeQueries';

export function findMockStoreCommunicationActor(storeSlug: string): CommunicationActor | null {
  const store = findMockStore(storeSlug);
  if (!store) {
    return null;
  }
  if (storeSlug === demoCommunicationActors.seller.storeSlug) {
    return { ...demoCommunicationActors.seller };
  }
  const owner = mockLoginAccounts.find(account => account.managedStoreSlugs.includes(storeSlug));
  return {
    id: `demo-seller-${storeSlug}`,
    displayName: owner?.name ?? `${store.name} owner (demo)`,
    role: 'store_member',
    storeSlug,
  };
}
