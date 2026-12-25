<?php
// SQL definitions mirror database/queries.sql. Keep the two files synchronized.
return [
     ["title" => "Top 20 Songs and Their Artists - 2025", "note" => "2025 streams across all platforms. RANK gives equal totals equal ranks; Song ID breaks ties for the 20-row cutoff.", "sql" => <<<'SQL'
SELECT s.song_title,
        va.artist_names,
        al.album_titles,
        SUM(CASE WHEN sr.report_year = 2025 THEN sr.stream_count ELSE 0 END) AS total_streams_2025,
        RANK() OVER (ORDER BY SUM(CASE WHEN sr.report_year = 2025 THEN sr.stream_count ELSE 0 END) DESC) AS popularity_rank
FROM songs s
LEFT JOIN vw_song_artists va ON va.song_id = s.song_id
LEFT JOIN vw_song_albums al ON al.song_id = s.song_id
LEFT JOIN streaming_records sr ON sr.song_id = s.song_id
GROUP BY s.song_id, s.song_title, va.artist_names, al.album_titles
ORDER BY total_streams_2025 DESC, s.song_id
LIMIT 20
SQL
     ],
     ["title" => "Award-Winning Songs - 2024", "note" => "Songs awarded in 2024. Commercial totals cover all recorded years; the lowest chart number is the highest position.", "sql" => <<<'SQL'
WITH award_songs AS (
   SELECT DISTINCT sa.song_id
   FROM song_awards sa JOIN awards a ON a.award_id = sa.award_id
   WHERE a.award_year = 2024
),
award_names AS (
   SELECT sa.song_id, GROUP_CONCAT(DISTINCT CONCAT(a.award_name, ' (', a.award_year, ')') ORDER BY a.award_name SEPARATOR ', ') AS awards
   FROM song_awards sa JOIN awards a ON a.award_id = sa.award_id
   WHERE a.award_year = 2024 GROUP BY sa.song_id
)
SELECT s.song_title, va.artist_names, vg.genre_names, an.awards,
        vst.total_streams, vss.total_recorded_sales, vhc.highest_chart_position
FROM award_songs aw
JOIN songs s ON s.song_id = aw.song_id
LEFT JOIN vw_song_artists va ON va.song_id = s.song_id
LEFT JOIN vw_song_genres vg ON vg.song_id = s.song_id
LEFT JOIN award_names an ON an.song_id = s.song_id
JOIN vw_song_stream_totals vst ON vst.song_id = s.song_id
JOIN vw_song_sales_totals vss ON vss.song_id = s.song_id
JOIN vw_song_highest_chart vhc ON vhc.song_id = s.song_id
ORDER BY vst.total_streams DESC, s.song_id
SQL
     ],
     ["title" => "Songs Meeting Listening Criteria", "note" => "Set intersection: duration > 180 seconds and total streams <= 1,000,000. Includes songs with no streaming records.", "sql" => <<<'SQL'
SELECT s.song_id, s.song_title, va.artist_names, s.duration_seconds, vst.total_streams
FROM songs s
JOIN vw_song_stream_totals vst ON vst.song_id = s.song_id
LEFT JOIN vw_song_artists va ON va.song_id = s.song_id
WHERE s.duration_seconds > 180
INTERSECT
SELECT s.song_id, s.song_title, va.artist_names, s.duration_seconds, vst.total_streams
FROM songs s
JOIN vw_song_stream_totals vst ON vst.song_id = s.song_id
LEFT JOIN vw_song_artists va ON va.song_id = s.song_id
WHERE vst.total_streams <= 1000000
ORDER BY artist_names, song_title
SQL
     ],
     ["title" => "Artists and Their Streaming Activity", "note" => "Every artist appears. Each collaborator receives the full streams of an associated song. Latest year is shown because exact activity dates are not stored.", "sql" => <<<'SQL'
WITH artist_song_totals AS (
   SELECT ar.artist_id, sa.song_id, vst.total_streams
   FROM artists ar
   LEFT JOIN song_artists sa ON sa.artist_id = ar.artist_id
   LEFT JOIN vw_song_stream_totals vst ON vst.song_id = sa.song_id
), artist_activity AS (
   SELECT sa.artist_id, MAX(sr.report_year) AS most_recent_streaming_year
   FROM song_artists sa LEFT JOIN streaming_records sr ON sr.song_id = sa.song_id
   GROUP BY sa.artist_id
)
SELECT ar.artist_name,
        COUNT(DISTINCT ast.song_id) AS associated_song_count,
        COALESCE(SUM(ast.total_streams), 0) AS total_streams_across_songs,
        aa.most_recent_streaming_year,
        CASE WHEN aa.most_recent_streaming_year IS NULL THEN 'No activity recorded' ELSE 'Activity recorded' END AS streaming_activity_status
FROM artists ar
LEFT JOIN artist_song_totals ast ON ast.artist_id = ar.artist_id
LEFT JOIN artist_activity aa ON aa.artist_id = ar.artist_id
GROUP BY ar.artist_id, ar.artist_name, aa.most_recent_streaming_year
ORDER BY (aa.most_recent_streaming_year IS NULL), total_streams_across_songs DESC, ar.artist_name
SQL
     ],
     ["title" => "Genre Popularity and Musical Characteristics", "note" => "Each song contributes once within each genre. Songs in two genres contribute to both genre summaries.", "sql" => <<<'SQL'
SELECT g.genre_name,
        COUNT(DISTINCT sg.song_id) AS song_count,
        COALESCE(SUM(vst.total_streams), 0) AS total_streams,
        COALESCE(SUM(vss.total_recorded_sales), 0) AS total_recorded_sales,
        ROUND(AVG(s.tempo_bpm), 2) AS average_tempo_bpm,
        SEC_TO_TIME(ROUND(AVG(s.duration_seconds))) AS average_duration
FROM genres g
LEFT JOIN song_genres sg ON sg.genre_id = g.genre_id
LEFT JOIN songs s ON s.song_id = sg.song_id
LEFT JOIN vw_song_stream_totals vst ON vst.song_id = s.song_id
LEFT JOIN vw_song_sales_totals vss ON vss.song_id = s.song_id
GROUP BY g.genre_id, g.genre_name
ORDER BY total_streams DESC, g.genre_name
SQL
     ],
     ["title" => "Instrumentation, Genre, and Commercial Success", "note" => "Tempo >= 100 BPM and (streams >= 1,000,000 OR peak chart position <= 20). Instrument type means the named instrument; no instruments means a cappella.", "sql" => <<<'SQL'
WITH qualified_songs AS (
   SELECT s.song_id, s.tempo_bpm, vst.total_streams
   FROM songs s
   JOIN vw_song_stream_totals vst ON vst.song_id = s.song_id
   LEFT JOIN vw_song_highest_chart vhc ON vhc.song_id = s.song_id
   WHERE s.tempo_bpm >= 100
     AND (vst.total_streams >= 1000000 OR vhc.highest_chart_position <= 20)
),
song_instrument_rows AS (
   SELECT DISTINCT qs.song_id, qs.tempo_bpm, qs.total_streams,
          COALESCE(i.instrument_name, 'a cappella') AS instrument_name
   FROM qualified_songs qs
   LEFT JOIN song_instruments si ON si.song_id = qs.song_id
   LEFT JOIN instruments i ON i.instrument_id = si.instrument_id
)
SELECT g.genre_name, sir.instrument_name,
        COUNT(DISTINCT sir.song_id) AS qualifying_song_count,
        SUM(sir.total_streams) AS total_streams,
        ROUND(SUM(sir.total_streams) / COUNT(DISTINCT sir.song_id), 2) AS average_streams_per_song,
        ROUND(AVG(sir.tempo_bpm), 2) AS average_tempo_bpm
FROM song_instrument_rows sir
JOIN song_genres sg ON sg.song_id = sir.song_id
JOIN genres g ON g.genre_id = sg.genre_id
GROUP BY g.genre_id, g.genre_name, sir.instrument_name
ORDER BY g.genre_name, average_streams_per_song DESC, sir.instrument_name
SQL
     ],
];
