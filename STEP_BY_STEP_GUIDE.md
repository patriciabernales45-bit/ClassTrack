# Class Track (Kotlin + Jetpack Compose + MySQL Workbench) - step by step
Screens: Landing page, Login / Register (with warnings), Home, Schedule, Add / Edit Class (overlap warning),
Subject Detail + Notes, Reminders (from 30 seconds), Profile, Settings, History, Edit Profile.

How the pieces talk (an Android app can NOT connect straight to MySQL, so a small PHP server sits in between):

    Android app (Kotlin + Compose)  -->  PHP files in XAMPP (classtrack_api)  -->  MySQL database (managed in MySQL Workbench)

## STEP 1 - Start XAMPP
XAMPP Control Panel -> Start **Apache** and **MySQL** (both green).

## STEP 2 - Create the database in MySQL Workbench
1. Open MySQL Workbench -> click your local connection (127.0.0.1, port 3306, user root, no password).
2. File -> Open SQL Script... -> database/classtrack_schema.sql -> click the lightning bolt.
3. Refresh the SCHEMAS panel: database **classtrack** with 3 tables (users, classes, notes).

**Already have the OLD database** (from the previous version)? Run  database/migrate_lead_seconds.sql  ONCE instead
(the reminder time is now stored in seconds).

## STEP 3 - Install the server files
1. Copy the whole folder **classtrack_api** into  C:\xampp\htdocs\   (replace the old files).
2. Test in the browser:  http://localhost/classtrack_api/auth.php
   You should see  {"ok":false,"error":"Please log in again"}  = the server works.

## STEP 4 - Create the Android project
Android Studio -> New Project -> **Empty Activity** (Compose). Name: ClassTrack, package com.example.classtrack,
Language Kotlin, Minimum SDK API 24.

## STEP 5 - Add the libraries
Open app_build_gradle_ADD_THIS.txt and follow it. Click **Sync Now**.

## STEP 6 - Copy my files
1. Right-click  app > src > main  in Android Studio -> Show in Explorer.
2. From this zip, copy EVERYTHING inside  app/src/main  (AndroidManifest.xml, java, res) into it. Click **Replace**.
3. Optional: delete the template's folder  java/com/example/classtrack/ui/theme.

## STEP 7 - Server address
Open Api.kt -> Config.BASE_URL:
- Emulator (same computer as XAMPP): http://10.0.2.2/classtrack_api/   (already set)
- Real phone on the same Wi-Fi:      http://YOUR-PC-IP/classtrack_api/   (cmd -> ipconfig -> IPv4 Address)

## STEP 8 - Run and test
Tools -> Device Manager -> Pixel phone (Android 14) -> green Run button.
1. **Register warnings:** try username "ab", email "abc", password "123" -> red warnings appear. Fix them -> it works.
2. **Overlap warning:** Schedule -> + Add Class -> Mon 9:00-10:00 AM -> Save. Add another class on Mon 9:30-10:30 AM
   -> a red "Schedule conflict" warning appears and it is NOT saved. Mon 10:00-11:00 AM is allowed.
3. **30-second reminder:** Reminders tab -> pick "30 sec" for a class that starts in about 2 minutes. About 30 seconds
   before it starts, the notification arrives. (Android 12: tap "Allow exact alarms" if the app asks.)
4. **Note reminder:** open a class -> + Add notes -> choose a date + time 2 minutes ahead -> Remind me: "30 sec" -> Save.
5. **Profile:** Profile tab -> tap the picture to change it, pencil = Edit Profile, gear = Settings, History, Log out, Delete Account.

## The rules the app checks
- Username: 3-30 characters (letters, numbers, spaces, . _ -).   Email: a valid address (name@gmail.com).
- Password: at least 8 characters with a letter and a number.
- Class: subject, at least one day, start before end, Valid Until (not in the past), and NO overlap with another class
  (same day + overlapping time + overlapping dates). A class that ends exactly when another starts is allowed.
- Reminder time: 30 seconds, 1 min, 5 min, 10 min, 15 min, 30 min, 1 hour, 2 hours or 1 day. Never less than 30 seconds.
The server checks the same rules again, so wrong data can never be saved.

## If you see errors
- "Cannot reach the server": XAMPP not running, wrong BASE_URL, or (real phone) different Wi-Fi.
- "Unknown column lead_sec": run database/migrate_lead_seconds.sql (STEP 2) or re-run the schema.
- Red "Unresolved reference": Sync Now again; check the libraries from STEP 5.
- "Database connection failed": start MySQL and run the schema. Wrong MySQL password? Edit classtrack_api/config.php.
