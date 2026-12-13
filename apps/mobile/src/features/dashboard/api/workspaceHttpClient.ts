export class WorkspaceHttpError extends Error {
  constructor(public readonly httpStatusCode: number, message: string) {
    super(message);
    this.name = 'WorkspaceHttpError';
  }
}

export type WorkspaceHttpConfiguration = {
  apiOrigin: string;
  getAccessToken: () => Promise<string | null>;
  fetchImplementation?: typeof fetch;
};

export function createWorkspaceHttpClient(configuration: WorkspaceHttpConfiguration) {
  const origin = new URL(configuration.apiOrigin);
  if (origin.protocol !== 'https:' || origin.username || origin.password || origin.search || origin.hash || (origin.pathname !== '/' && origin.pathname !== '')) {
    throw new Error('Configure an HTTPS API origin without credentials, path or query parameters.');
  }
  const requestFetch = configuration.fetchImplementation ?? fetch;
  return async function request<Data>(endpoint: string, validate: (value: unknown) => value is Data, method = 'GET', body?: unknown): Promise<Data> {
    const token = await configuration.getAccessToken();
    if (!token) {
      throw new WorkspaceHttpError(401, 'Sign in to open this workspace.');
    }
    const response = await requestFetch(`${origin.origin}/api/v1${endpoint}`, {
      method,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
      ...(body === undefined ? {} : { body: JSON.stringify(body) }),
    });
    if (!response.ok) {
      throw new WorkspaceHttpError(response.status, response.status === 401 ? 'Your session has expired.' : 'The workspace request could not be completed.');
    }
    const envelope: unknown = await response.json();
    if (!envelope || typeof envelope !== 'object' || !('data' in envelope) || !validate(envelope.data)) {
      throw new Error('The workspace API returned an invalid response.');
    }
    return envelope.data;
  };
}
