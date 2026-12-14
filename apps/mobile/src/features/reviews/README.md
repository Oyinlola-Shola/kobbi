# Buyer review reminders

The mobile app accepts an optional `ReviewRemindersApi` through `KobbiApplication` or `KobbiApplicationProviders`. No adapter is installed by default, including in demo mode. No backend endpoint or persistent review implementation is provided here.

An adapter must use the authenticated session for every operation, enforce buyer ownership on the server, and reject failures rather than reporting success. `getDueReminder` returns at most one reminder that the server has already determined is due, or `null`. The server must use the immutable buyer-confirmed receipt time and wait at least seven days; delivery or shipping timestamps are not receipt confirmation. It must also exclude reviewed, dismissed, and currently snoozed reminders. The returned buyer email must match the signed-in session. It is an additional client-side guard, not authorization.

Snooze and dismissal are server operations; their persistence and snooze duration are server-controlled. Submitting succeeds only after the adapter confirms a real server response. The backend must enforce eligibility and prevent duplicate reviews, including when a submission's outcome is uncertain and a buyer retries. The interface does not define HTTP routes or imply that these server capabilities already exist.

The account screen displays a due reminder when available. It keeps the result for the current authenticated session while navigating, clears it on a session or adapter change, and ignores stale asynchronous results. Failed reminder lookups are logged; failed user actions remain visible for retry.
