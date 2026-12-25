# Database design

## Schema overview

The database is centered on the songs table. Many-to-many bridge tables represent collaborations, album appearances, genre classification, instrumentation and awards.

| Entity or relation | Primary key | Purpose |
|---|---|---|
| songs | song_id | Song metadata and musical characteristics |
| artists | artist_id | Artist details |
| albums | album_id | Album metadata |
| genres | genre_id | Genre lookup |
| instruments | instrument_id | Instrument lookup |
| platforms | platform_id | Streaming platform lookup |
| awards | award_id | Award name and year |
| song_artists | song_id, artist_id | Artist credits and billing order |
| song_albums | song_id, album_id | Album appearances and track number |
| song_genres | song_id, genre_id | Genre classifications and primary flag |
| song_instruments | song_id, instrument_order | Up to three instrument positions |
| song_awards | song_id, award_id | Song award associations |
| streaming_records | song_id, platform_id, report_year | Annual platform streams |
| sales_records | song_id, report_year | Annual sales units |
| chart_records | song_id, report_year | One selected annual chart position |

The bridge tables separate relationship attributes from descriptive entity attributes. Annual records separate repeated measures from the song metadata. Foreign keys reference their parent tables; constraints and indexes are defined in the supplied schema.

## Reporting assumptions

- Stream counts and sales units are annual facts, not lifetime totals. Totals are calculated from records.
- Each credited artist receives the full stream total for a collaborative song; artist totals are not divided among contributors.
- A song in multiple genres contributes once to each associated genre. Genre totals should not be summed to calculate a unique overall total.
- The chart schema supports one selected chart per song per year; the lowest chart-position number is best.
- No named instrument is displayed as a cappella in the instrumentation report. The input schema permits a NULL instrument ID; the report treats it the same as a missing instrument.
- Six views aggregate or format album, artist, genre, streaming, sales and chart data at song level. Pre-aggregation reduces join fan-out when reporting across many-to-many relations.

These notes describe the recovered implementation, rather than earlier course-design drafts whose report definitions or keys may differ.
