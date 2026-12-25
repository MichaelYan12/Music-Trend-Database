# Music Trends Database

A relational database and PHP reporting application for exploring musical characteristics and commercial performance. Originally developed for CSCI 3287 (Database Systems) at the University of Colorado Denver in December 2026.

## Features

The application generates six read-only SQL reports:

1. Top 20 songs and their artists by 2025 streams
2. Award-winning songs in 2024 and their commercial performance
3. Songs longer than three minutes with no more than one million recorded streams (set intersection)
4. Artist streaming activity, including artists without recorded activity
5. Genre popularity, average tempo and duration
6. Instrumentation, genre and commercial success

The database contains 15 relational tables, six SQL views and a fictional dataset with 1,000 songs, 50 artists, 420 albums and 8,775 annual streaming records. Reports use joins, aggregation, common table expressions, a ranking window function and INTERSECT.

## Technologies

- MySQL 8.0.31 or newer (INTERSECT support)
- PHP 8.3 with mysqli (original documented local test environment)
- HTML and CSS
- ER modeling, keys, referential integrity and normalization

## Repository structure

- `database/schema.sql` — tables, constraints, indexes and views
- `database/seed.sql` — original fictional dataset
- `database/queries.sql` — standalone report queries
- `web/index.php` — report application
- `web/reports.php` — SQL queries and report metadata
- `web/config.example.php` — database configuration template
- `web/.htaccess` — Apache access rules (only applied by Apache)
- `docs/database-design.md` — schema and reporting assumptions
- `docs/troubleshooting.md` — troubleshooting guide
- `docs/validation.md` — recovery checks and expected results

## Run locally

Use a new, empty local MySQL database dedicated to this demo, not an existing school or production database. Import the schema and seed only once.

1. Install MySQL 8.0.31+ and PHP 8.3 with the mysqli extension.
2. In MySQL Workbench, create an empty schema named `music_trends_demo`, then select it as the default schema. Execute `database/schema.sql` and then `database/seed.sql` against it. To view reports directly in Workbench, execute `database/queries.sql`.
3. Use a MySQL account that has SELECT permission on the demo schema for the web application. Keep its password private.
4. Copy `web/config.example.php` to `web/config.php`. Set the host (usually 127.0.0.1 for a TCP local connection), port (usually 3306), database name, username and password to match your local database. Alternatively, use DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD environment variables. Never commit the real configuration file.
5. From the project root, run these commands in a terminal:

     php -v
     php -m
     php -S 127.0.0.1:8000 -t web

6. Open http://127.0.0.1:8000/ in your browser. Check all six reports against the row counts in [validation notes](docs/validation.md). Stop the development server with Ctrl+C.

The PHP built-in server is for local demonstration only and does not enforce Apache .htaccess rules. Do not bind it to a public network interface or deploy the demo with real customer data.

## Documentation

- [Database design](docs/database-design.md)
- [Troubleshooting](docs/troubleshooting.md)
- [Validation and recovery notes](docs/validation.md)

## Dataset and recovery status

All records are fictional and are used for academic demonstration. The original schema and seed were retained. The PHP source and standalone queries were recovered from the project's archived code listing, with PDF line-wrap artifacts corrected. The two versions of the six queries were checked for consistency. A limited SQLite compatibility test confirmed the data and report logic; a fresh end-to-end PHP/MySQL run remains to be performed.

## Author

Michael Yan — Computer Science Graduate, University of Colorado Denver
