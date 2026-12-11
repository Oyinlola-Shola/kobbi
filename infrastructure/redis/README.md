# Redis

Kobbi uses Redis for the cache (`CACHE_STORE=redis`), queues (`QUEUE_CONNECTION=redis`), sessions, rate limiting, distributed locks for financial operations, and deduplication keys for advertising events.

- Bind to the private interface and require a password (`requirepass`).
- Enable append-only persistence so queued jobs survive restarts.
- Use separate logical databases or key prefixes for cache and queues, so flushing the cache never drops jobs.
