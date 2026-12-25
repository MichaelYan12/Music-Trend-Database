# Troubleshooting guide

These are suggested diagnostic procedures, not an incident log or a claim that each fault occurred.

| Symptom | Checks |
|---|---|
| HTTP 503 / database unavailable | Verify MySQL is running; confirm host, port, schema, credentials, and mysqli availability. Check the PHP server error log privately. |
| HTTP 500 / one report fails | Verify the MySQL version (8.0.31+), imported views and SELECT permissions. Run the specific query in a SQL client and examine the error. |
| Reports return no rows | Confirm seed.sql imported successfully into the same database. Count songs and streaming records and inspect report filters. |
| Unexpected aggregate totals | Check the grain of annual fact rows and whether joins multiply results. Compare song-level views with source records. |
| Authentication error | Confirm database username, host and permissions. Do not paste passwords into public GitHub issues or logs. |

Useful read-only diagnostics:

    SELECT DATABASE();
    SELECT VERSION();
    SHOW FULL TABLES;
    SELECT COUNT(*) FROM songs;
    SELECT COUNT(*) FROM streaming_records;

The page displays general error messages and logs underlying exceptions server-side. For a support report, record the environment versions, the affected report, expected vs actual behavior, sanitized error message, reproduction steps and resolution status.
