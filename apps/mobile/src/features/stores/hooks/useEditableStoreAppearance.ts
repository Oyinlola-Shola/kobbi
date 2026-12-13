import type { StoreAppearance } from '@kobbi/api-contracts';
import { useCallback, useEffect, useState } from 'react';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { useCatalogApi } from '../../../app/providers/CatalogApiProvider';
import type { ErrorKind } from '../../../app/routes/routeDefinitions';
import { classifyRequestError } from '../../../hooks/useCatalogQuery';
import { readHttpStatusCode } from '../../../utils/readHttpStatusCode';

export type EditableStoreAppearanceState =
  | { status: 'loading' }
  | { status: 'editable'; appearance: StoreAppearance }
  | { status: 'signInRequired' }
  | { status: 'ownerOnly' }
  | { status: 'error'; errorKind: ErrorKind };

export function useEditableStoreAppearance(storeSlug: string): EditableStoreAppearanceState & { retry: () => void } {
  const catalogApi = useCatalogApi();
  const { session } = useAuthenticationSession();
  const [state, setState] = useState<EditableStoreAppearanceState>({ status: 'loading' });
  const [attemptNumber, setAttemptNumber] = useState(0);
  const sessionKey = session?.email ?? "";

  useEffect(() => {
    if (!session) {
      setState({ status: 'signInRequired' });
      return;
    }
    if (session.demoRole && (session.demoRole !== 'store_owner' || !session.managedStoreSlugs.includes(storeSlug))) {
      setState({ status: 'ownerOnly' });
      return;
    }
    let isCurrent = true;
    setState({ status: 'loading' });
    catalogApi
      .getEditableStoreAppearance(storeSlug)
      .then(appearance => isCurrent && setState({ status: 'editable', appearance }))
      .catch((error: unknown) => {
        if (!isCurrent) {
          return;
        }
        const httpStatusCode = readHttpStatusCode(error);
        if (httpStatusCode === 401) {
          setState({ status: 'signInRequired' });
        } else if (httpStatusCode === 403) {
          setState({ status: 'ownerOnly' });
        } else {
          setState({ status: 'error', errorKind: classifyRequestError(error) });
        }
      });
    return () => {
      isCurrent = false;
    };
  }, [catalogApi, session, sessionKey, storeSlug, attemptNumber]);

  const retry = useCallback(() => setAttemptNumber(currentAttempt => currentAttempt + 1), []);
  if (!session) {
    return { status: 'signInRequired', retry };
  }
  if (session.demoRole && (session.demoRole !== 'store_owner' || !session.managedStoreSlugs.includes(storeSlug))) {
    return { status: 'ownerOnly', retry };
  }
  return { ...state, retry };
}
