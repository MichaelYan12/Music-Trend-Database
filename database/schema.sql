-- Music Trends Database - MySQL 8.0.31+ / tested on MySQL 8.4.
-- Select an EMPTY database in phpMyAdmin before importing.
-- This script deliberately fails on existing tables; it never drops user data.
SET NAMES utf8mb4;

CREATE TABLE artists (
  artist_id INT PRIMARY KEY,
  artist_name VARCHAR(120) NOT NULL UNIQUE,
  debut_year SMALLINT NOT NULL CHECK (debut_year BETWEEN 1900 AND 2100)
) ENGINE=InnoDB;

CREATE TABLE albums (
  album_id INT PRIMARY KEY,
  album_title VARCHAR(160) NOT NULL,
  release_date DATE NOT NULL,
  label_name VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE songs (
  song_id INT PRIMARY KEY,
  song_title VARCHAR(160) NOT NULL,
  release_date DATE NOT NULL,
  duration_seconds SMALLINT UNSIGNED NOT NULL CHECK (duration_seconds > 0),
  tempo_bpm DECIMAL(5,2) NOT NULL CHECK (tempo_bpm BETWEEN 20 AND 240),
  musical_key VARCHAR(30) NOT NULL,
  danceability DECIMAL(4,3) NOT NULL CHECK (danceability BETWEEN 0 AND 1),
  energy DECIMAL(4,3) NOT NULL CHECK (energy BETWEEN 0 AND 1),
  valence DECIMAL(4,3) NOT NULL CHECK (valence BETWEEN 0 AND 1),
  acousticness DECIMAL(4,3) NOT NULL CHECK (acousticness BETWEEN 0 AND 1)
) ENGINE=InnoDB;

CREATE TABLE song_albums (
  song_id INT NOT NULL,
  album_id INT NOT NULL,
  track_number SMALLINT UNSIGNED NULL,
  PRIMARY KEY (song_id, album_id),
  FOREIGN KEY (song_id) REFERENCES songs(song_id),
  FOREIGN KEY (album_id) REFERENCES albums(album_id)
) ENGINE=InnoDB;

CREATE TABLE song_artists (
  song_id INT NOT NULL,
  artist_id INT NOT NULL,
  role ENUM('Primary','Featured','Remixer','Composer') NOT NULL DEFAULT 'Primary',
  billing_order TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (song_id, artist_id),
  FOREIGN KEY (song_id) REFERENCES songs(song_id),
  FOREIGN KEY (artist_id) REFERENCES artists(artist_id)
) ENGINE=InnoDB;

CREATE TABLE genres (
  genre_id INT PRIMARY KEY,
  genre_name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE song_genres (
  song_id INT NOT NULL,
  genre_id INT NOT NULL,
  is_primary BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (song_id, genre_id),
  FOREIGN KEY (song_id) REFERENCES songs(song_id),
  FOREIGN KEY (genre_id) REFERENCES genres(genre_id)
) ENGINE=InnoDB;

CREATE TABLE instruments (
  instrument_id INT PRIMARY KEY,
  instrument_name VARCHAR(80) NOT NULL UNIQUE,
  instrument_family VARCHAR(80) NOT NULL,
  is_electronic BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;

CREATE TABLE song_instruments (
  song_id INT NOT NULL,
  instrument_id INT NULL,
  instrument_order TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (song_id, instrument_order),
  UNIQUE (song_id, instrument_id),
  CHECK (instrument_order BETWEEN 1 AND 3),
  FOREIGN KEY (song_id) REFERENCES songs(song_id),
  FOREIGN KEY (instrument_id) REFERENCES instruments(instrument_id)
) ENGINE=InnoDB;

CREATE TABLE platforms (
  platform_id INT PRIMARY KEY,
  platform_name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE streaming_records (
  song_id INT NOT NULL,
  platform_id INT NOT NULL,
  report_year SMALLINT NOT NULL CHECK (report_year BETWEEN 2000 AND 2100),
  stream_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (song_id, platform_id, report_year),
  FOREIGN KEY (song_id) REFERENCES songs(song_id),
  FOREIGN KEY (platform_id) REFERENCES platforms(platform_id)
) ENGINE=InnoDB;

CREATE TABLE sales_records (
  song_id INT NOT NULL,
  report_year SMALLINT NOT NULL CHECK (report_year BETWEEN 2000 AND 2100),
  units_sold INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (song_id, report_year),
  FOREIGN KEY (song_id) REFERENCES songs(song_id)
) ENGINE=InnoDB;

CREATE TABLE chart_records (
  song_id INT NOT NULL,
  report_year SMALLINT NOT NULL CHECK (report_year BETWEEN 2000 AND 2100),
  chart_name VARCHAR(100) NOT NULL,
  chart_position TINYINT UNSIGNED NOT NULL CHECK (chart_position BETWEEN 1 AND 100),
  PRIMARY KEY (song_id, report_year),
  FOREIGN KEY (song_id) REFERENCES songs(song_id)
) ENGINE=InnoDB;

CREATE TABLE awards (
  award_id INT PRIMARY KEY,
  award_name VARCHAR(120) NOT NULL,
  award_year SMALLINT NOT NULL CHECK (award_year BETWEEN 2000 AND 2100),
  UNIQUE (award_name, award_year)
) ENGINE=InnoDB;

CREATE TABLE song_awards (
  song_id INT NOT NULL,
  award_id INT NOT NULL,
  PRIMARY KEY (song_id, award_id),
  FOREIGN KEY (song_id) REFERENCES songs(song_id),
  FOREIGN KEY (award_id) REFERENCES awards(award_id)
) ENGINE=InnoDB;

CREATE INDEX idx_stream_year ON streaming_records(report_year);
CREATE INDEX idx_sales_year ON sales_records(report_year);
CREATE INDEX idx_chart_position ON chart_records(chart_position);
CREATE INDEX idx_award_year ON awards(award_year);

CREATE VIEW vw_song_albums AS
SELECT sa.song_id, GROUP_CONCAT(DISTINCT a.album_title ORDER BY a.release_date SEPARATOR ', ') AS album_titles
FROM song_albums sa JOIN albums a ON a.album_id = sa.album_id
GROUP BY sa.song_id;

CREATE VIEW vw_song_artists AS
SELECT sa.song_id, GROUP_CONCAT(DISTINCT ar.artist_name ORDER BY sa.billing_order SEPARATOR ', ') AS artist_names
FROM song_artists sa JOIN artists ar ON ar.artist_id = sa.artist_id
GROUP BY sa.song_id;

CREATE VIEW vw_song_genres AS
SELECT sg.song_id,
  GROUP_CONCAT(DISTINCT g.genre_name ORDER BY sg.is_primary DESC, g.genre_name SEPARATOR ', ') AS genre_names,
  MAX(CASE WHEN sg.is_primary = 1 THEN g.genre_name END) AS primary_genre
FROM song_genres sg JOIN genres g ON g.genre_id = sg.genre_id
GROUP BY sg.song_id;

CREATE VIEW vw_song_stream_totals AS
SELECT s.song_id, COALESCE(SUM(sr.stream_count), 0) AS total_streams
FROM songs s LEFT JOIN streaming_records sr ON sr.song_id = s.song_id
GROUP BY s.song_id;

CREATE VIEW vw_song_sales_totals AS
SELECT s.song_id, COALESCE(SUM(sr.units_sold), 0) AS total_recorded_sales
FROM songs s LEFT JOIN sales_records sr ON sr.song_id = s.song_id
GROUP BY s.song_id;

CREATE VIEW vw_song_highest_chart AS
SELECT s.song_id, MIN(cr.chart_position) AS highest_chart_position
FROM songs s LEFT JOIN chart_records cr ON cr.song_id = s.song_id
GROUP BY s.song_id;
