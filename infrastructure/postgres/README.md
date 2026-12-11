# PostgreSQL

- One database per environment (`kobbi`), shared by all stores. There are no per-store databases.
- Use one application role (`kobbi`) with DML and DDL privileges for migrations. A separate read-only role can be used for reporting.
- Listen on the private interface only. Never expose port 5432 publicly.
- Back up nightly with `pg_dump` (custom format), encrypt the dump, and upload it to the private `kobbi-backups` R2 bucket. Run a restore test regularly.
- Financial integrity relies on PostgreSQL features (composite foreign keys, check constraints, triggers, `SELECT ... FOR UPDATE`). See [`../../docs/database/database-architecture.md`](../../docs/database/database-architecture.md).
