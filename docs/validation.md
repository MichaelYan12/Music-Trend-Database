# Recovery validation

The original database/schema.sql and database/seed.sql were supplied as standalone files and preserved byte-for-byte. The schema also matched the archived listing after whitespace normalization.

The archived source listing contained index.php, reports.php, config.example.php, .htaccess and queries.sql. They were recovered by removing listing line numbers and joining PDF-wrap artifacts. Each of the six SQL definitions in reports.php matched the corresponding standalone query (ignoring whitespace and statement terminators).

## Limited local check

PHP and MySQL were not installed in the recovery environment. A supplementary, in-memory SQLite 3.55 check adapted MySQL-specific syntax (including GROUP_CONCAT, unsigned types, ENUM, session settings and SEC_TO_TIME) **only in the test**. The delivered SQL remains MySQL SQL. The original dataset loaded into the adapted schema with foreign-key checks enabled and no violations. This is not a MySQL execution or PHP integration test.

| Report | Rows observed in compatibility check |
|---|---:|
| Top 20 songs (2025) | 20 |
| Award-winning songs (2024) | 15 |
| Listening criteria | 816 |
| Artist streaming activity | 50 |
| Genre popularity | 10 |
| Instrumentation, genre and commercial success | 62 |

The first three counts match the archived browser report. The first song of report 1 is Song 0225 with 2,088,000 streams in 2025, and the first song of report 2 is Song 0140.

For final validation, run all six queries on MySQL 8.0.31+ and open the PHP application. Confirm the counts and report contents, inspect the PHP error log, and capture a fresh screenshot with no credentials or school account paths visible.

The archived course PDFs are not included here because they contain course-specific server details and some earlier design assumptions. The repository documentation summarizes the recovered implementation.
