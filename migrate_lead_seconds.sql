-- =====================================================================
-- ONLY if you already created the database with the OLD schema (lead time in minutes).
-- Run this ONCE in MySQL Workbench. It changes the reminder lead time to SECONDS.
-- (If you are starting fresh, just run classtrack_schema.sql and skip this file.)
-- =====================================================================
USE classtrack;
ALTER TABLE classes CHANGE lead_min lead_sec INT DEFAULT 600;
UPDATE classes SET lead_sec = lead_sec * 60;
ALTER TABLE notes CHANGE lead_min lead_sec INT DEFAULT 0;
UPDATE notes SET lead_sec = lead_sec * 60;
