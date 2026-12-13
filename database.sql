-- ============================================================
--  URL Shortener database
--  Run this whole script in MySQL Workbench (lightning icon).
-- ============================================================

CREATE DATABASE IF NOT EXISTS url_shortener
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE url_shortener;

CREATE TABLE IF NOT EXISTS urls (
    id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    long_url     TEXT          NOT NULL,
    short_code   VARCHAR(16)   NOT NULL,
    clicks       INT UNSIGNED  NOT NULL DEFAULT 0,
    created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_clicked TIMESTAMP     NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_short_code (short_code)
) ENGINE=InnoDB;
