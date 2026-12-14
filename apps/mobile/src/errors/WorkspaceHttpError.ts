export class WorkspaceHttpError extends Error {
  constructor(public readonly httpStatusCode: number, message: string) {
    super(message);
    this.name = 'WorkspaceHttpError';
  }
}
