EC Shift Sign-up Website (CSCU9B3)
==================================

Plain HTML + PHP + MySQL. No CSS or JavaScript. All data is fake demo data.

Requirements
------------
XAMPP (Windows/Mac) or MAMP (Mac): Apache, PHP 8+ and MySQL/MariaDB.

Installation (about 5 minutes)
------------------------------
1. Copy the folder "ec-events" into htdocs (XAMPP: C:\xampp\htdocs or
   /Applications/XAMPP/htdocs; MAMP: /Applications/MAMP/htdocs).
2. Start Apache and MySQL.
3. Open http://localhost/phpmyadmin -> Import -> choose database.sql -> Go.
   This creates the database "ec_events" with 4 tables (users, events, shifts, bookings) and the demo data.
   (Warning: the script drops and recreates "ec_events" if it already exists.)
4. Check config.php:
     XAMPP: DB_USER 'root', DB_PASS '',     DB_PORT 3306 (default)
     MAMP:  DB_USER 'root', DB_PASS 'root', DB_PORT 8889
5. Open http://localhost/ec-events/login.php
   (MAMP may use http://localhost:8888/ec-events/login.php)

Without XAMPP/MAMP: with PHP 8+ and MySQL installed, import database.sql
(mysql -uroot < database.sql), then run "php -S localhost:8000" inside this
folder and open http://localhost:8000/login.php

Demo accounts
-------------
DEMO001-DEMO006 use the password:  Demo@2026
The Student ID is used as the username.

  Student ID  Name               Existing booking
  DEMO001     Demo Member One    Spring Concert Ushers (18:00–22:00)
  DEMO002     Demo Member Two    Spring Concert Ushers (18:00–22:00)
  DEMO003     Demo Member Three  Welcome Fair Crew (08:00–12:00)
  DEMO004     Demo Member Four   none
  DEMO005     Demo Member Five   none (cancelled Spring Concert Ushers)
  DEMO006     Demo Member Six    none
  DEMO007     Demo Member Seven  not activated: use "Set your password" first
  DEMO008     Demo Member Eight  not activated: use "Set your password" first

"Spring Concert Ushers" is full. It stays visible to DEMO001 and DEMO002
(Registered + Withdraw) and is hidden from everyone else until a place is freed.

Files
-----
  config.php       database settings, timezone, late-cancel hour
  db.php           PDO connection
  helpers.php      escaping, CSRF token, flash messages, page header/footer
  auth.php         redirects to login.php if not logged in
  index.php        sends the visitor to login.php or events.php
  login.php        log in with Student ID + password (shows the demo accounts
                   only on the online demo, where a file demo_note.php exists)
  activate.php     first-time password for listed members who have none yet
  logout.php       log out
  events.php       upcoming events with places left, View details / Registered + Withdraw
  event.php        event details, choose shifts, Register button
  book.php         clash warning + all-or-nothing shift booking
  my_bookings.php  member's confirmed bookings, per-shift Withdraw link
  cancel.php       withdraw from chosen shifts with a required reason (late flag after 21:00 the day before)
  database.sql     schema + demo data

Online demo
-----------
https://eventclubofbuv.infinityfree.io  (same demo data; log in as DEMO001 / Demo@2026)

Tests
-----
tests/run_tests.sh (in the zip, next to this folder) re-imports database.sql and runs
test cases T01-T31 against http://localhost:8000 with curl. The HTML responses from
the last run are in tests/evidence.
