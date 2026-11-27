-- =====================================================================
-- SAMPLE DATA so the Home screen has something to show.
-- 1) First REGISTER in the app (so your account exists).
-- 2) Change the email below to the one you registered with.
-- 3) Run this script in MySQL Workbench (lightning bolt).
-- 4) The app reloads the data by itself every 30 seconds.
-- =====================================================================
USE classtrack;

SET @email = 'your_email@example.com';                 -- <<< CHANGE THIS
SET @uid   = (SELECT id FROM users WHERE email = @email);

-- DAYOFWEEK(CURDATE()) = today's weekday (1 = Sunday ... 7 = Saturday), so these classes happen TODAY.
-- start_min / end_min = minutes after midnight (540 = 9:00 AM, 780 = 1:00 PM).
INSERT INTO classes (user_id, subject, days, start_min, end_min, room, instructor, section, `year`, sem, code,
                     from_date, until_date, lead_sec, remind) VALUES
(@uid, 'Mobile Application',               CAST(DAYOFWEEK(CURDATE()) AS CHAR),  540,  780, 'Room 115 Acad', 'Mam', '3rd - Section F', '2026-2027', '1st Semester', '123456', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 600, 1),
(@uid, 'Integrative Programming and technologies 1', CAST(DAYOFWEEK(CURDATE()) AS CHAR), 840, 900, 'CSFLD22', '', '3rd - Section F', '2026-2027', '1st Semester', '123457', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 600, 1),
(@uid, 'IT Service Management', '3', 480, 540, 'CSFLD23', '', '3rd - Section F', '2026-2027', '1st Semester', '123458', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 600, 1);

-- a pinned note for the first subject (shows in "Pinned notes")
INSERT INTO notes (class_id, text, pinned, remind_at, lead_sec)
SELECT id, 'Midterm presentation - Tuesday 9:00 AM', 1, 0, 0
FROM classes WHERE user_id = @uid AND subject = 'Mobile Application' ORDER BY id DESC LIMIT 1;

-- to see what you have:  SELECT * FROM classes;
