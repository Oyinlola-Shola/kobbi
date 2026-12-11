# Monitoring

- Health: Laravel's `/up` endpoint for the API; HTTP checks on the web host.
- Queues: alert on failed jobs (`failed_jobs`) and on growing queue length.
- Financial: alert on reconciliation mismatches, webhook signature failures, and withdrawal reversals.
- Logs: ship Laravel logs and Nginx access logs off the VPS. Never log secrets, tokens, or full account numbers.
