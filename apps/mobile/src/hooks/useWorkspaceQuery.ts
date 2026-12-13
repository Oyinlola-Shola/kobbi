import { useCallback, useEffect, useRef, useState } from 'react';
import type { ErrorKind } from '../app/routes/routeDefinitions';
import { readHttpStatusCode } from '../utils/readHttpStatusCode';
import { classifyRequestError } from './useCatalogQuery';

type WorkspaceQueryState<Data> =
  | { status: 'loading' }
  | { status: 'success'; data: Data }
  | { status: 'error'; errorKind: ErrorKind };

export function useWorkspaceQuery<Data>(load: () => Promise<Data>, key: string) {
  const [state, setState] = useState<WorkspaceQueryState<Data>>({ status: 'loading' });
  const [attempt, setAttempt] = useState(0);
  const loadReference = useRef(load);
  loadReference.current = load;
  useEffect(() => {
    let current = true;
    setState({ status: 'loading' });
    loadReference.current().then(data => {
      if (current) {
        setState({ status: 'success', data });
      }
    }).catch((error: unknown) => {
      if (current) {
        const status = readHttpStatusCode(error);
        setState({ status: 'error', errorKind: status === 403 || status === 404 ? 'notFound' : classifyRequestError(error) });
      }
    });
    return () => { current = false; };
  }, [key, attempt]);
  const retry = useCallback(() => setAttempt(value => value + 1), []);
  return { ...state, retry };
}
