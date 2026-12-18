# EC Shift Sign-up Website

**CSCU9B3 PHP Assessment 2026**

Name: [TODO: your name]
Student ID: [TODO: your student ID]
Date of submission: [TODO: date]

---

## 1. Use Case

**Use case:** An EC member registers for shifts at an event.

**Actor:** A member of EC (the event crew) who has an account. Members log in with their Student ID, which they already know, so there is no separate username to remember.

**Goal:** To secure a place on one or more shifts of an upcoming event.

**Preconditions:**
- The member's Student ID is on the EC member list and they have a password.
- At least one upcoming event has a shift with a free place.

**Main flow (successful):**
1. The member opens the website and enters their Student ID and password.
2. The website shows the list of upcoming events. Each one shows its date and time, location, a short description and how many places are left.
3. The member opens the details page of one event. It lists the event's shifts, each with its time and number of free places.
4. The member ticks one or more shifts and presses **Register for selected shifts**.
5. The website confirms the registration. The chosen shifts are now shown as registered, and the event's number of places left goes down.
6. The member opens **My bookings** and sees the new shifts, each with a **Withdraw** link and the time by which they must withdraw to avoid a late cancellation.

**Alternative flows (unsuccessful or interrupted):**
- **A1 Wrong details (step 1):** The Student ID or password is wrong. The member sees "Incorrect Student ID or password" and stays on the login page. The message does not say which of the two was wrong.
- **A2 First visit (step 1):** The member is on the EC list but has never set a password. They follow **Set your password**, enter their Student ID and a new password twice, and are then logged in and greeted by name.
- **A3 No shift chosen (step 4):** The member presses the button without ticking a shift and is asked to choose at least one.
- **A4 Time clash (step 4):** A chosen shift overlaps a shift the member already holds. The website lists the overlap and asks whether to continue. The member can press **Confirm anyway** or go back and change their choice.
- **A5 Place taken meanwhile (step 4):** Another member takes the last place on a chosen shift just before this member presses the button. Nothing is booked, the member is told which shift became full, and the shifts that are still available stay ticked so they can try again.
- **A6 Already registered (step 4):** The member submits a shift they already hold, for example by sending the form again. Nothing is booked twice and they are told so.

**Outcomes:**
- **Success:** The member holds a place on every shift they chose, and each of those shifts has one place fewer for others.
- **Failure:** No place is taken on any shift (all or nothing). The member is told why and can choose again.

## 2. Architecture Design

The website uses a three-tier client–server architecture (Figure 1). The **web browser** shows plain HTML pages and sends the user's input as HTTP requests: GET requests for links (for example `event.php?id=1`) and POST requests for forms (log in, set password, register, withdraw). The **web server** (Apache with PHP, or PHP's built-in server during development) runs one PHP script per page. Each script reads the request, checks that the member is logged in (except on the login and set-password pages), and talks to the **MySQL database** through PDO using prepared statements. MySQL returns result sets, PHP turns them into an HTML page, and the server sends that page back to the browser.

The site was not deployed to a public host. It runs locally under XAMPP or MAMP, or with `php -S`, and section 6 discusses what would change if it were deployed.

A PHP session links requests from the same browser. After a successful login the server stores the member's `user_id` in the session, which is kept on the server and identified by a cookie. Every protected page includes `auth.php` first, which sends anyone without a session back to the login page.

After a form has been processed successfully, the script answers with a redirect (the Post/Redirect/Get pattern), and a one-off "flash" message stored in the session carries the result to the next page. This stops a browser refresh from submitting the same form twice.

```mermaid
flowchart LR
    B["Web browser<br/>(HTML forms and links)"]
    S["Web server<br/>Apache + PHP scripts<br/>login.php, activate.php, events.php,<br/>event.php, book.php, my_bookings.php,<br/>cancel.php"]
    D[("MySQL database<br/>ec_events")]
    B -- "HTTP GET / POST<br/>(form fields, session cookie)" --> S
    S -- "SQL via PDO<br/>(prepared statements)" --> D
    D -- "Result set" --> S
    S -- "HTML page or redirect" --> B
```
*Figure 1: Architecture and flow of data and commands.*

Figure 2 shows the messages exchanged when a member registers for shifts (main flow steps 4–5 and alternative flows A4–A6).

```mermaid
sequenceDiagram
    participant B as Browser
    participant P as book.php
    participant M as MySQL
    B->>P: POST event_id, shift_ids[], CSRF token
    P->>M: SELECT chosen shifts of this event (not started)
    P->>M: SELECT member's overlapping confirmed shifts
    opt overlap found and not yet confirmed
        P-->>B: Clash warning page with "Confirm anyway" (request ends here)
    end
    P->>M: BEGIN, then SELECT ... FOR UPDATE on chosen shifts
    P->>M: Per shift: does the member hold it? COUNT confirmed bookings
    alt every shift is free and not already held
        P->>M: INSERT ... ON DUPLICATE KEY UPDATE, then COMMIT
        P-->>B: Redirect to event page, "Registration complete."
    else a shift is full or already held
        P->>M: ROLLBACK
        P-->>B: Redirect to event page, "... Nothing was booked."
    end
```
*Figure 2: Sequence of requests when registering for shifts.*

## 3. Database Design

The database `ec_events` has four tables (Figure 3). Events are split into shifts because that is how EC staffs events: members volunteer for a time slot rather than a whole day, and each slot needs a different number of people.

```mermaid
erDiagram
    direction LR
    USERS ||--o{ BOOKINGS : makes
    SHIFTS ||--o{ BOOKINGS : "is booked in"
    EVENTS ||--|{ SHIFTS : "is split into"
    USERS {
        int user_id PK
        varchar student_id UK
        varchar password_hash "NULL until activated"
        varchar full_name
        varchar department
    }
    EVENTS {
        int event_id PK
        varchar title
        text description
        varchar location
        datetime posted_at
    }
    SHIFTS {
        int shift_id PK
        int event_id FK
        datetime start_at
        datetime end_at
        int capacity
    }
    BOOKINGS {
        int user_id PK,FK
        int shift_id PK,FK
        enum status "confirmed or cancelled"
        datetime booked_at
        datetime cancelled_at
        varchar cancel_reason
        tinyint is_late
    }
```
*Figure 3: Entity–relationship diagram of the `ec_events` database.*

**users** holds one row per EC member. `user_id` is an auto-increment surrogate primary key, so other tables refer to a small integer that never changes. `student_id` is the username: it is already unique to each student, so it has a `UNIQUE` constraint and members have nothing new to remember. `password_hash` stores a bcrypt hash, never the password itself. It may be `NULL` for a member who is on the EC list but has not yet chosen a password. `full_name` and `department` let the site greet the member and show EC which team someone belongs to.

**events** holds the five events: `title`, `description`, `location`, and `posted_at`, which orders the list. An event has no time or capacity of its own; these belong to its shifts.

**shifts** holds the time slots, each with `start_at`, `end_at` and `capacity`. `shift_id` is a surrogate key because a shift has no natural unique value: two events can have shifts at the same time. `event_id` is a foreign key to `events`, so the database refuses a shift for an event that does not exist, and with `ON DELETE CASCADE` deleting an event deletes its shifts. `CHECK` constraints require `capacity > 0` and `end_at > start_at`, and an index on `(event_id, start_at)` supports the most common query, an event's upcoming shifts.

**bookings** links a member to a shift and resolves the many-to-many relationship between users and shifts. Its primary key is the composite `(user_id, shift_id)`. The database itself therefore guarantees that a member has at most one row per shift, so a repeated submission can never create a duplicate booking. Both columns are also foreign keys, to `users` and `shifts`, so a booking can only refer to a real member and a real shift, and `ON DELETE CASCADE` removes a member's bookings if the member is deleted. Cancelling does not delete the row. It sets `status` to `cancelled` and records `cancelled_at`, `cancel_reason` and `is_late`, so EC keeps a record of withdrawals and late cancellations. If the member registers again, the same row is switched back to `confirmed`. An index on `(shift_id, status)` makes counting confirmed places quick.

The number of places left is **not stored**. It is always calculated as `capacity` minus the number of `confirmed` bookings for the shift, so it cannot drift out of step with the bookings.

**How the design supports the use case:**

| Use case step | Tables | Query |
|---|---|---|
| 1. Log in | users | `SELECT user_id, password_hash, full_name FROM users WHERE student_id = ?` |
| A2. Set first password | users | `UPDATE users SET password_hash = ? WHERE student_id = ? AND password_hash IS NULL` |
| 2. List events with places left | events, shifts, bookings | Sum of `capacity − COUNT(confirmed)` over each event's upcoming shifts; events with none left are left out |
| 3. Show an event's shifts | shifts, bookings | Per shift: `capacity − COUNT(confirmed)` and whether this member holds it |
| A4. Clash check | bookings, shifts, events | Member's confirmed shifts where `start_at < new end AND end_at > new start` |
| 4–5, A5, A6. Register | shifts, bookings | Lock chosen shifts `FOR UPDATE`, check and count, then `INSERT … ON DUPLICATE KEY UPDATE` |
| 6. My bookings | bookings, shifts, events | Member's `confirmed` bookings joined to shift and event, ordered by start time |
| Withdraw | bookings | `UPDATE bookings SET status = 'cancelled', cancelled_at = NOW(), cancel_reason = ?, is_late = ? …` |

**Demo data.** The five events take place in March–April 2027, so they are still upcoming when the work is marked, and they have eight shifts between them. Several shifts were set up for particular tests: a shift with a capacity of 1 (two members competing for the last place), a shift that is already full, and two events on the same evening whose shifts overlap (the clash warning). There are eight demo members: six with the password `Demo@2026` and two who have not yet set a password.

## 4. Implementation

Every page is a PHP script that mixes HTML with PHP. Shared code lives in four small files: `config.php` (settings), `db.php` (one PDO connection per request), `helpers.php` (escaping, CSRF tokens, flash messages, page header and footer) and `auth.php` (the login check described in section 2). PHP and MySQL are both set to the same time zone (+07:00), so that times calculated in PHP and `NOW()` in SQL agree. A typical page follows the same steps: read and validate the input, run prepared SQL statements, then print HTML in which every value from the database or the user is escaped with `htmlspecialchars` (through the helper `e()`).

**Logging in.** `login.php` looks the member up by Student ID and checks the password against the stored hash:

```php
$stmt = db()->prepare('SELECT user_id, password_hash, full_name FROM users
                       WHERE student_id = ?');
$stmt->execute([$student_id]);
$user = $stmt->fetch();
// ...
if ($user && $user['password_hash'] !== null
        && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true);   // new session id (prevents session fixation)
    $_SESSION['user_id']   = (int) $user['user_id'];
    // ...
```

The same message is shown whether the ID or the password is wrong, and a member with no password yet cannot log in.

**Listing events with places left.** `events.php` works out the free places of each event's upcoming shifts in one query. The `HAVING` clause removes events with no places left, except where the member already holds one of the event's shifts. Those stay visible, marked **Registered**, so the member can still find them and withdraw. This is my reading of "exclude any events with zero places": a full event is hidden from everyone who could not book it anyway.

```sql
SELECT e.event_id, e.title, e.description, e.location,
       -- ...
       SUM(s.capacity - (SELECT COUNT(*) FROM bookings b
                         WHERE b.shift_id = s.shift_id
                           AND b.status = 'confirmed')) AS places_left,
       -- ...
       SUM(EXISTS (SELECT 1 FROM bookings b
                   WHERE b.shift_id = s.shift_id AND b.user_id = ?
                     AND b.status = 'confirmed')) AS my_shifts,
       e.posted_at
FROM events e
JOIN shifts s ON s.event_id = e.event_id AND s.start_at > NOW()
GROUP BY e.event_id, e.title, e.description, e.location, e.posted_at
HAVING my_shifts > 0 OR places_left > 0
ORDER BY e.posted_at DESC
```

**Registering.** The details page (`event.php`) lists the shifts as checkboxes in a form that posts to `book.php`. That script first checks that every submitted ID is a whole number and an upcoming shift of that event, and shows the clash warning if needed. It then runs a transaction. `SELECT … FOR UPDATE` locks the chosen shift rows, so two members competing for the last place are dealt with one after the other, and the second one finds the shift full. If any chosen shift is full or already held, the transaction is rolled back and nothing is booked:

```php
$pdo->beginTransaction();
$stmt = $pdo->prepare("SELECT shift_id, start_at, end_at, capacity FROM shifts
                       WHERE shift_id IN ($marks) ORDER BY shift_id FOR UPDATE");
$stmt->execute($shift_ids);
// ... per shift: already held? count confirmed bookings; roll back if any is full ...
$ins = $pdo->prepare("INSERT INTO bookings (user_id, shift_id, status, booked_at)
                      VALUES (?, ?, 'confirmed', NOW())
                      ON DUPLICATE KEY UPDATE status = 'confirmed', booked_at = NOW(),
                          cancelled_at = NULL, cancel_reason = NULL, is_late = 0");
// ... run $ins once per shift ...
$pdo->commit();
```

`$marks` is a list of `?` placeholders, one per chosen shift, so even the `IN (…)` list is a prepared statement. The rows are locked in ID order so that two transactions cannot deadlock, and `ON DUPLICATE KEY UPDATE` reuses the existing row when a member registers again after withdrawing.

**My bookings and withdrawing.** `my_bookings.php` joins `bookings`, `shifts` and `events` to list the member's confirmed shifts, each with a Withdraw link unless it has already started. `cancel.php` only accepts shifts that the member holds and that have not started, and requires a reason of up to 255 characters. It marks the chosen rows as cancelled and sets `is_late` when the request arrives at or after 21:00 on the day before the shift.

**Setting a first password.** `activate.php` checks the new password (matching, at least 8 characters, at most 72 bytes) and then sets the hash only where it is still empty, in a single statement. An existing password can therefore never be overwritten, and if two people try the same ID at once only one succeeds:

```php
$stmt = db()->prepare('UPDATE users SET password_hash = ?
                       WHERE student_id = ? AND password_hash IS NULL');
$stmt->execute([password_hash($password, PASSWORD_DEFAULT), $student_id]);
```

**Security measures used throughout:** prepared statements against SQL injection, output escaping against cross-site scripting, a per-session CSRF token checked on every POST form, bcrypt password hashing, and a new session ID at login.

## 5. Testing

I tested the site against a fresh copy of the database. A shell script (`tests/run_tests.sh`) re-imports `database.sql`, then uses `curl`, with a separate cookie jar for each simulated member, to drive the real pages over HTTP. It checks each HTML response and, where relevant, queries the database directly to confirm what was stored. Every response is saved as evidence. Some tests change data temporarily to reach a situation that cannot be produced on demand. For example, T09 adds a five-second pause inside the booking transaction so that two members can be made to compete for the last place, and T14 moves a shift's start time to either side of the 21:00 deadline. All 32 checks passed on 7 December 2026.

The use case is covered step by step: T01 (steps 1–2), T21 (step 3), T07 (steps 4–5) and T22 (step 6), with the alternative flows tested by T02–T03 (A1), T24 (A2), T20 (A3), T10 (A4), T09 and T18 (A5) and T08 (A6). For the four required functions, T01–T04 and T23–T31 test logging in and validation; T05, T05b, T06 and T12 test the list of events with places left and the hiding of full events; T07–T10, T13 and T18–T21 test signing up with the button; and T11–T17 and T22 test listing bookings and cancelling them.

| ID | What was tested | Expected result | Result |
|---|---|---|---|
| T01 | Log in with a correct Student ID and password | Available events page | Pass |
| T02 | Correct ID, wrong password | "Incorrect Student ID or password" | Pass |
| T03 | Unknown Student ID | The same message as T02 | Pass |
| T04 | Open the events page without logging in | Redirect to login page | Pass |
| T05 | Full event (Spring Concert Ushers) for a member not on it | Not listed | Pass |
| T05b | Same full event for a member who holds a place | Listed as Registered, with Withdraw | Pass |
| T06 | Places left shown for each event | Equal to the count calculated in SQL (9, 1, 8, 6) | Pass |
| T21 | Details page: two shifts, one shift, full shift, invalid id | Checkboxes listed; single shift pre-ticked; "Full" shown; invalid id rejected | Pass |
| T07 | Register for both shifts of an event at once | Both booked; places 9 → 7 | Pass |
| T08 | Resubmit the same registration | No extra rows; "already booked" | Pass |
| T09 | Two members register for the last place at the same time | Exactly one succeeds; the other is told it became full | Pass |
| T10 | Register for an overlapping shift | Clash warning; Confirm anyway books it | Pass |
| T11 | Withdraw with an empty reason | Error; booking kept | Pass |
| T12 | Withdraw with a reason | Status cancelled, reason stored; event shows 1 place again | Pass |
| T13 | Register again after withdrawing | Same row reused (still one row) | Pass |
| T14 | Withdraw before / after 21:00 the day before | `is_late` = 0 / 1 | Pass |
| T15 | `<script>` typed into the reason | Shown as text, not run | Pass |
| T16 | Withdraw another member's booking (GET and POST) | Refused; their booking unchanged | Pass |
| T22 | A shift that has already started | Not offered, cannot be withdrawn | Pass |
| T17 | Withdraw from one of two shifts | The other shift is kept | Pass |
| T18 | Choose two shifts, one of them full | Nothing booked; valid choice stays ticked | Pass |
| T19 | Submit a shift ID from another event, or a non-numeric ID | Rejected; nothing booked | Pass |
| T20 | Register with no shift ticked | "Please choose at least one shift" | Pass |
| T23 | Log in as a member who has no password yet | Normal login error, no PHP warning | Pass |
| T24 | Set a first password | Logged in, greeted with name and department | Pass |
| T25 | Log in with the new password; try to set it again | Login works; second attempt refused | Pass |
| T26 | Set a password for an active account / unknown ID | Same refusal message; old password still works | Pass |
| T27 | Passwords do not match / shorter than 8 characters | Error; nothing saved | Pass |
| T31 | NUL byte, over 72 bytes, 7 accented letters, only spaces | All refused; nothing saved | Pass |
| T28 | Student ID with spaces around it | Activates normally | Pass |
| T29 | Open Set your password while logged in | Redirect to events | Pass |
| T30 | Submit Set your password without the CSRF token | Refused ("form has expired") | Pass |

The screenshots below show the main flow and the most important alternative flows.

[Insert image: Anh_report/Fig4_events_list_T01.png]
*Figure 4: Available events with places left after logging in (T01).*

[Insert image: Anh_report/Fig6_event_details_T21.png]
*Figure 5: Choosing shifts on the event details page (T21).*

[Insert image: Anh_report/Fig7_last_place_taken_T09.png]
*Figure 6: The second member is told the last place has gone and nothing was booked (T09).*

[Insert image: Anh_report/Fig8_clash_warning_T10.png]
*Figure 7: Time clash warning with the Confirm anyway option (T10).*

[Insert image: Anh_report/Fig9_withdrawn_T12.png]
*Figure 8: After withdrawing, Spring Concert Ushers reappears with one place left (T12).*

[Insert image: Anh_report/Fig10_my_bookings_T22.png]
*Figure 9: My bookings; T22 moved the first shift into the past (hence 7 Dec 2026), so it can no longer be withdrawn.*

## 6. Data Management Considerations

If the website were deployed for EC, it would hold personal data: names, Student IDs, departments, the events and times each member attends, and free-text reasons for withdrawing. This data needs protecting both technically and legally.

**Technical considerations**
- **Passwords:** Passwords are stored only as bcrypt hashes (`password_hash`) and checked with `password_verify`, so a stolen copy of the database does not reveal them. Bcrypt only uses the first 72 bytes of a password, so longer passwords are refused when they are set rather than silently cut.
- **Injection and scripting:** All SQL uses prepared statements, so user input cannot change a query. All output is escaped, so a cancellation reason containing `<script>` is displayed as text rather than run (T15).
- **Sessions and forms:** The session ID is renewed at login, and every form carries a CSRF token, so another website cannot submit forms on a member's behalf. A deployed site would also need HTTPS, so that passwords and session cookies are not sent in clear text, and the session cookie should be marked `Secure`, `HttpOnly` and `SameSite`.
- **Access control:** Members can only see and change their own bookings, because the SQL always filters by the logged-in `user_id` (T16). Login errors do not reveal whether a Student ID exists.
- **Account activation:** Members on the EC list set their own first password, so anyone who knows an unactivated Student ID could claim it first. A real deployment should send a one-time code to the member's university email before the password can be set, and should limit repeated login attempts.
- **Database account and backups:** The demo connects to MySQL as `root`. In production the site should use an account with only the permissions it needs. Backups should be encrypted, access to them restricted, and restoring from them tested.

**Legal and ethical considerations**
- **Law:** In the UK, the UK GDPR and the Data Protection Act 2018 apply. EC, or the university, would be the data controller and would need a lawful basis for processing (Article 6); legitimate interests in organising volunteers, or consent, would be the likely choices. The site currently runs on Vietnam time. If EC operated in Vietnam, the Law on Personal Data Protection, in force since 1 January 2026 and building on the earlier Decree 13/2023/NĐ-CP, would set similar duties, including consent and telling members how their data is processed.
- **Transparency:** Members should be given a short privacy notice saying what is collected, why, who can see it and how long it is kept.
- **Data minimisation:** Only what is needed to organise shifts is collected. No email address, phone number or date of birth is stored. The department field should be kept only if EC actually uses it.
- **Retention:** Booking history and cancellation reasons should be deleted or anonymised after a set period, for example at the end of the academic year, and a member's data should be removed when they leave EC.
- **Sensitive free text:** A withdrawal reason may reveal health or personal circumstances, which can be special category data (Article 9). The form should ask members not to include medical details, and only the core team members who need the reasons should see them.
- **Fairness of the late flag:** Late cancellations are recorded. EC should tell members how this record is used, and should not use it to penalise someone who withdrew because of illness or an emergency.
- **Members' rights:** Members have the right to access, correct and delete their data (Articles 15–17). EC needs a simple way to handle these requests, for example by exporting or deleting one member's rows.
- **Demo data:** All data in the submitted database is fictional (DEMO001–DEMO008), so no real personal data was processed during development or testing.

## References

Data Protection Act 2018, c. 12. Available at: https://www.legislation.gov.uk/ukpga/2018/12/contents

Government of Vietnam (2023) *Decree No. 13/2023/NĐ-CP on Personal Data Protection*. Hanoi: Government of Vietnam.

National Assembly of Vietnam (2025) *Law on Personal Data Protection (Law No. 91/2025/QH15)*. Hanoi: National Assembly of Vietnam.

UK GDPR: Regulation (EU) 2016/679 (General Data Protection Regulation), as retained in UK law by the European Union (Withdrawal) Act 2018 and amended. Available at: https://www.legislation.gov.uk/eur/2016/679/contents
