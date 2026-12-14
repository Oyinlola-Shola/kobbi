export class CommunicationAccessError extends Error {
  constructor(public readonly status: 403 | 404 | 409 | 422, message: string) {
    super(message);
    this.name = 'CommunicationAccessError';
  }
}
