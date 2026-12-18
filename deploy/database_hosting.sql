-- Hosting version of ec-events/database.sql: shared hosting gives you one database
-- with a fixed name, so this file creates the tables inside the database you select
-- in phpMyAdmin instead of creating ec_events itself. Same tables and demo data.

DROP TABLE IF EXISTS bookings, shifts, events, users;

CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  student_id    VARCHAR(20)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NULL,     -- NULL = listed member who has not set a password yet
  full_name     VARCHAR(100) NOT NULL,
  department    VARCHAR(50)  NOT NULL
) ENGINE=InnoDB;

CREATE TABLE events (
  event_id    INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(120) NOT NULL,
  description TEXT,
  location    VARCHAR(100) NOT NULL,
  posted_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE shifts (
  shift_id  INT AUTO_INCREMENT PRIMARY KEY,
  event_id  INT NOT NULL,
  start_at  DATETIME NOT NULL,
  end_at    DATETIME NOT NULL,
  capacity  INT NOT NULL CHECK (capacity > 0),
  CHECK (end_at > start_at),
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
  INDEX idx_event_start (event_id, start_at)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  user_id       INT NOT NULL,
  shift_id      INT NOT NULL,
  status        ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  booked_at     DATETIME NOT NULL,
  cancelled_at  DATETIME NULL,
  cancel_reason VARCHAR(255) NULL,
  is_late       TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, shift_id),
  FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE,
  FOREIGN KEY (shift_id) REFERENCES shifts(shift_id) ON DELETE CASCADE,
  INDEX idx_shift_status (shift_id, status)
) ENGINE=InnoDB;

-- 8 demo members (Student ID is the username): 6 active, 2 not yet activated
INSERT INTO users (user_id, student_id, password_hash, full_name, department) VALUES
(1, 'DEMO001', '$2y$12$43T1i.2ZQRQwzcnIm7AB/up7zOOMVuMZ7zgZ.MRoXXPU6G0TXeutK', 'Demo Member One',   'Operations'),
(2, 'DEMO002', '$2y$12$43T1i.2ZQRQwzcnIm7AB/up7zOOMVuMZ7zgZ.MRoXXPU6G0TXeutK', 'Demo Member Two',   'Media'),
(3, 'DEMO003', '$2y$12$43T1i.2ZQRQwzcnIm7AB/up7zOOMVuMZ7zgZ.MRoXXPU6G0TXeutK', 'Demo Member Three', 'Logistics'),
(4, 'DEMO004', '$2y$12$43T1i.2ZQRQwzcnIm7AB/up7zOOMVuMZ7zgZ.MRoXXPU6G0TXeutK', 'Demo Member Four',  'PR'),
(5, 'DEMO005', '$2y$12$43T1i.2ZQRQwzcnIm7AB/up7zOOMVuMZ7zgZ.MRoXXPU6G0TXeutK', 'Demo Member Five',  'HR'),
(6, 'DEMO006', '$2y$12$43T1i.2ZQRQwzcnIm7AB/up7zOOMVuMZ7zgZ.MRoXXPU6G0TXeutK', 'Demo Member Six',   'Operations'),
-- not yet activated: password set via activate.php
(7, 'DEMO007', NULL, 'Demo Member Seven', 'Media'),
(8, 'DEMO008', NULL, 'Demo Member Eight', 'Logistics');

-- 5 events, each chosen for a test case
INSERT INTO events (event_id, title, description, location, posted_at) VALUES
(1, 'Welcome Fair Crew',
    'Help set up club stalls, greet new students and hand out leaflets at the Welcome Fair.',
    'Main Hall', '2026-11-20 09:00:00'),
(2, 'Charity Run Marshals',
    'Guide runners along the route and keep the course clear during the charity run.',
    'Sports Field', '2026-11-22 09:00:00'),
(3, 'Spring Concert Ushers',
    'Check tickets, show guests to their seats and help with crowd flow at the Spring Concert.',
    'Auditorium', '2026-11-24 09:00:00'),
(4, 'Photography Workshop Helpers',
    'Prepare equipment and support the guest photographer during the evening workshop.',
    'Room B201', '2026-11-26 09:00:00'),
(5, 'Year-End Gala Setup',
    'Decorate the venue, arrange tables and test sound and lighting before the Year-End Gala.',
    'Rooftop', '2026-11-28 09:00:00');

-- Shifts: event 1 has two, event 4 has two, event 5 has two, events 2 and 3 have one
INSERT INTO shifts (shift_id, event_id, start_at, end_at, capacity) VALUES
(1, 1, '2027-03-06 08:00:00', '2027-03-06 12:00:00', 5),
(2, 1, '2027-03-06 12:00:00', '2027-03-06 17:00:00', 5),
(3, 2, '2027-03-13 06:30:00', '2027-03-13 11:30:00', 1),
(4, 3, '2027-03-20 18:00:00', '2027-03-20 22:00:00', 2),
(5, 4, '2027-03-20 19:00:00', '2027-03-20 20:00:00', 4),
(6, 4, '2027-03-20 20:00:00', '2027-03-20 21:00:00', 4),
(7, 5, '2027-04-03 14:00:00', '2027-04-03 17:00:00', 3),
(8, 5, '2027-04-03 17:00:00', '2027-04-03 20:00:00', 3);

-- Existing bookings: shift 4 (event 3) is full (DEMO001 + DEMO002); DEMO005 cancelled it earlier
INSERT INTO bookings (user_id, shift_id, status, booked_at, cancelled_at, cancel_reason, is_late) VALUES
(1, 4, 'confirmed', '2026-11-25 10:15:00', NULL, NULL, 0),
(2, 4, 'confirmed', '2026-11-25 11:40:00', NULL, NULL, 0),
(3, 1, 'confirmed', '2026-11-21 08:30:00', NULL, NULL, 0),
(5, 4, 'cancelled', '2026-11-24 20:05:00', '2026-11-26 16:20:00', 'Clashes with a coursework deadline.', 0);
