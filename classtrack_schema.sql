-- =====================================================================
-- CLASS TRACK DATABASE  (open this file in MySQL Workbench and run it)
-- Workbench: File > Open SQL Script... > pick this file > click the lightning bolt
-- =====================================================================
CREATE DATABASE IF NOT EXISTS classtrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE classtrack;

-- 1) users: one row per account
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,          -- the password is stored scrambled (hashed), never as plain text
    token         VARCHAR(64)  NOT NULL,          -- the app sends this "key" with every request
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2) classes: one row per subject schedule
CREATE TABLE IF NOT EXISTS classes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    subject     VARCHAR(150) NOT NULL,
    days        VARCHAR(20)  NOT NULL,            -- e.g. "2,4" = Monday + Wednesday (1=Sun ... 7=Sat)
    start_min   INT NOT NULL,                     -- minutes after midnight (9:00 AM = 540)
    end_min     INT NOT NULL,
    room        VARCHAR(100) DEFAULT '',
    instructor  VARCHAR(100) DEFAULT '',
    section     VARCHAR(100) DEFAULT '',
    `year`      VARCHAR(30)  DEFAULT '',          -- Academic Year, e.g. 2026-2027
    sem         VARCHAR(30)  DEFAULT '',          -- Semester, e.g. 1st Semester
    code        VARCHAR(30)  DEFAULT '',          -- Class ID
    from_date   DATE NOT NULL,                    -- first valid day
    until_date  DATE NOT NULL,                    -- "Valid Until": after this the class moves to History
    lead_sec    INT DEFAULT 600,                  -- reminder lead time in SECONDS (minimum 30)
    remind      TINYINT DEFAULT 1,
    archived    TINYINT DEFAULT 0,                -- 1 = History
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 3) notes: notes of a subject
CREATE TABLE IF NOT EXISTS notes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    class_id   INT NOT NULL,
    text       TEXT NOT NULL,
    pinned     TINYINT DEFAULT 0,
    remind_at  BIGINT DEFAULT 0,                  -- related date/time in milliseconds (0 = none)
    lead_sec   INT DEFAULT 0,                     -- reminder lead time in SECONDS (0 = no reminder, minimum 30)
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
);
