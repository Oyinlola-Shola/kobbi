export function readHttpStatusCode(error: unknown): number | null {
  if (typeof error === 'object' && error !== null && 'httpStatusCode' in error && typeof error.httpStatusCode === 'number') {
    return error.httpStatusCode;
  }
  return null;
}
