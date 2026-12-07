# Shift Registration Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Members open an event's details page, tick one or more shifts, register, and later withdraw from any of those shifts; the event list shows **Registered** + **Withdraw** for events they hold shifts in.

**Architecture:** Plain PHP pages over MySQL, as today. A new `shifts` table sits between `events` and `bookings`; `bookings` is keyed `(user_id, shift_id)`. A new page `event.php` holds the shift form; `book.php` and `cancel.php` work on a list of `shift_ids[]` inside one transaction each.

**Tech Stack:** PHP 8 (PDO, no framework), MySQL 8 InnoDB, bash + curl integration tests (`tests/run_tests.sh`). No CSS, no JavaScript.

**Spec:** `docs/superpowers/specs/2026-12-07-shift-registration-design.md`

## Global Constraints

- Plain HTML + PHP + MySQL. No CSS, no JavaScript.
- Every POST form carries `csrf_field()` and its handler calls `check_csrf()` first. Every printed value goes through `e()`.
- Time zone `Asia/Ho_Chi_Minh`; late deadline `LATE_CANCEL_HOUR = 21` on the day before the **shift** starts (`late_deadline()` unchanged).
- Exactly 5 demo events, dates in March–April 2027; 6 demo users unchanged; password `Demo@2026`.
- Do not commit to the git repo rooted at `/Users/henrynguyen`. Work in a new repo at `/Users/henrynguyen/Database Report 2026`, branch `shifts`.
- Do not modify or regenerate `ec-events.zip` (it is the event-level submission).
- UI copy is English and fixed by this plan (see "Copy" in each task). Times print as `H:i`, ranges with an en dash `–`.
- Tests run with: PHP server `cd ec-events && php -S localhost:8000` in one terminal, then `bash tests/run_tests.sh` from the project root. The script reloads `database.sql` at start and end.

## Review Focus

1. **Tampered `shift_ids[]`** (ids from another event, non-numeric, duplicates, a shift already started): must be rejected or ignored without writing anything. Pinned by T19 (Task 3).
2. **One shift full among several chosen**: nothing is written and the valid choices come back ticked. Pinned by T18 (Task 3).
3. **Withdrawing someone else's shift by editing the form**: no row changes. Pinned by T16 (Task 4).
4. **Registered member on a full event**: event still listed for them with Withdraw, hidden for others. Pinned by T05 (Task 1).
5. **Partly started event** (morning shift started, afternoon not): only the unstarted shifts are offered, counted and withdrawable. Pinned by T22 (Task 4).

---

## Seed data (used by every task)

Shift ids are fixed so tests can refer to them.

| shift_id | event_id | start_at | end_at | capacity |
|---|---|---|---|---|
| 1 | 1 Welcome Fair Crew | 2027-03-06 08:00 | 12:00 | 5 |
| 2 | 1 | 2027-03-06 12:00 | 17:00 | 5 |
| 3 | 2 Charity Run Marshals | 2027-03-13 06:30 | 11:30 | 1 |
| 4 | 3 Spring Concert Ushers | 2027-03-20 18:00 | 22:00 | 2 |
| 5 | 4 Photography Workshop Helpers | 2027-03-20 19:00 | 20:00 | 4 |
| 6 | 4 | 2027-03-20 20:00 | 21:00 | 4 |
| 7 | 5 Year-End Gala Setup | 2027-04-03 14:00 | 17:00 | 3 |
| 8 | 5 | 2027-04-03 17:00 | 20:00 | 3 |

Bookings: `(1,4) confirmed 2026-11-25 10:15`, `(2,4) confirmed 2026-11-25 11:40`, `(3,1) confirmed 2026-11-21 08:30`, `(5,4) cancelled` booked `2026-11-24 20:05`, cancelled `2026-11-26 16:20`, reason `Clashes with a coursework deadline.`. Event titles, descriptions, locations and `posted_at` stay as today.

---

### Task 1: Repo, schema, seed and the event list

**Files:**
- Create: `/Users/henrynguyen/Database Report 2026/.gitignore`
- Modify: `ec-events/database.sql` (whole schema + seed)
- Modify: `ec-events/helpers.php` (add helpers)
- Modify: `ec-events/events.php` (whole page)
- Modify: `tests/run_tests.sh` (helpers, T05, T06)

**Interfaces:**
- Produces (in `helpers.php`):
  - `format_shift(string $start, string $end): string` → `"14:00–17:00"`; if the dates differ, `"Sat 3 Apr 2027, 22:00 – Sun 4 Apr 2027, 02:00"` (same as `format_when` for multi-day).
  - `places_label(int $n, bool $multi): string` → `$multi` ? `"8 shift places left"` / `"1 shift place left"` : `"3 places left"` / `"1 place left"`.
  - `keep_choice(int $event_id, array $shift_ids): void` and `take_choice(int $event_id): array` — store chosen ids in `$_SESSION['choice']` for one later read, like flash; `take_choice` returns `int[]` (empty if none or for another event) and clears it.
- Produces (schema): tables `events(event_id, title, description, location, posted_at)`, `shifts(shift_id, event_id, start_at, end_at, capacity)`, `bookings(user_id, shift_id, status, booked_at, cancelled_at, cancel_reason, is_late)` exactly as spec §6.

- [ ] **Step 1: Create the project repo and baseline commit**

```bash
cd "/Users/henrynguyen/Database Report 2026"
git init
printf 'RP1/\n*.zip\n*.docx\n.DS_Store\n' > .gitignore
git add .gitignore ec-events tests docs *.md
git commit -m "chore: baseline event-level submission (16/16 tests)"
git switch -c shifts
```
Expected: `git -C "/Users/henrynguyen/Database Report 2026" rev-parse --show-toplevel` prints `/Users/henrynguyen/Database Report 2026`.

- [ ] **Step 2: Update test helpers, T05 and T06 in `tests/run_tests.sh`**

Add a helper next to `has`/`hasnot`:
```bash
left_of() { grep -A8 "<h2>$2</h2>" "$1" | grep -oE '[0-9]+ (shift )?places? left' | grep -oE '^[0-9]+'; }
```
Replace T05 with two checks (after T01, log in `u1` as DEMO001 into `$EV/T05_registered_full.html`):
```bash
result T05 "Full Spring Concert Ushers hidden for DEMO004" "$(hasnot "$EV/T05_full_event_hidden.html" 'Spring Concert Ushers')"
grep -A10 '<h2>Spring Concert Ushers</h2>' "$EV/T05_registered_full.html" | grep -q 'Registered' && \
grep -A10 '<h2>Spring Concert Ushers</h2>' "$EV/T05_registered_full.html" | grep -q 'cancel.php?event_id=3'
result T05b "Full event still listed for DEMO001 with Registered + Withdraw" $?
```
Replace T06's DB query and page lookup:
```bash
left=$($SQL "SELECT SUM(s.capacity-(SELECT COUNT(*) FROM bookings b WHERE b.shift_id=s.shift_id AND b.status='confirmed')) FROM shifts s WHERE s.event_id=$id AND s.start_at>NOW()")
page=$(left_of "$EV/T01_login_ok.html" "$title")
```
Expected values on first load: event 1 = 9, event 2 = 1, event 4 = 8, event 5 = 6.

- [ ] **Step 3: Run tests to verify T05b and T06 fail**

Run: `bash tests/run_tests.sh`
Expected: `FAIL  T05b` and `FAIL  T06` (the import itself fails or the page still shows the old counts). T01–T04 PASS.

- [ ] **Step 4: Rewrite `ec-events/database.sql`**

Schema exactly as spec §6 (keep `users` and its 6 rows unchanged), events without `start_at`/`end_at`/`capacity`, shifts and bookings from "Seed data" above with explicit `shift_id` values. Keep the file header comment and `DROP DATABASE IF EXISTS`.

- [ ] **Step 5: Add `format_shift`, `places_label`, `keep_choice`, `take_choice` to `helpers.php`**

- [ ] **Step 6: Rewrite `ec-events/events.php`**

Rule (spec §7): list an event if it has at least one shift with `start_at > NOW()` and either one of those shifts has a free place, or `$uid` holds a confirmed booking on one of those shifts. Order by `posted_at DESC`. Per event compute: window `MIN(start_at)`/`MAX(end_at)` over unstarted shifts (print with `format_when`), `places_left` = sum over unstarted shifts, `shift_count` = number of shifts in the event (all, for `places_label`'s `$multi = shift_count > 1`), `my_shifts` = count of the member's confirmed unstarted shifts. Remove the POST form.

Copy, per card after the description:
- `my_shifts = 0`: `<a href="event.php?id=N">View details</a>`
- `my_shifts > 0`: `<p><strong>Registered · 2 shifts</strong>` (`1 shift` when one) then `<a href="event.php?id=N">View details</a> | <a href="cancel.php?event_id=N">Withdraw</a>` with `aria-label="View details: {title}"` / `aria-label="Withdraw from {title}"`.
- Places line: `<strong>{places_label}</strong>`.
- Empty list: `<p>No events with places left.</p>` (unchanged).

- [ ] **Step 7: Run tests to verify T01–T06 pass**

Run: `bash tests/run_tests.sh`
Expected: PASS for T01, T02, T03, T04, T05, T05b, T06. Later tests may FAIL until Tasks 2–4.

- [ ] **Step 8: Commit**

```bash
git add ec-events/database.sql ec-events/helpers.php ec-events/events.php tests/run_tests.sh
git commit -m "feat: shifts table and shift-aware event list"
```

---

### Task 2: Event details page

**Files:**
- Create: `ec-events/event.php`
- Modify: `tests/run_tests.sh` (add T21 before T07)

**Interfaces:**
- Consumes: `format_when`, `format_shift`, `places_label`, `take_choice` (Task 1).
- Produces: page `event.php?id=N`; form `POST book.php` with fields `csrf`, `event_id`, `shift_ids[]` (one checkbox per open shift, `value` = shift_id). Task 3 redirects to `event.php?id=N`.

- [ ] **Step 1: Write T21 (runs as DEMO004 right after T06)**

```bash
# T21 details page
get u4 "event.php?id=1" "$EV/T21_details_two_shifts.html"
get u4 "event.php?id=2" "$EV/T21_details_one_shift.html"
get u4 "event.php?id=3" "$EV/T21_details_full.html"
get u4 "event.php?id=999" "$EV/T21_details_missing.html"
f="$EV/T21_details_two_shifts.html"
grep -q 'Choose your shifts' "$f" && grep -q 'name="shift_ids\[\]" value="1"' "$f" && grep -q 'name="shift_ids\[\]" value="2"' "$f" \
 && grep -q 'Register for selected shifts' "$f" && grep -q '4 places left' "$f" \
 && grep -q 'value="3" checked' "$EV/T21_details_one_shift.html" \
 && grep -q 'Full' "$EV/T21_details_full.html" && grep -q 'value="4" disabled' "$EV/T21_details_full.html" \
 && grep -q 'That event is not available' "$EV/T21_details_missing.html"
result T21 "Details page lists shifts, pre-ticks a single shift, marks Full, rejects bad id" $?
```

- [ ] **Step 2: Run tests to verify T21 fails**

Run: `bash tests/run_tests.sh`
Expected: `FAIL  T21`.

- [ ] **Step 3: Write `ec-events/event.php`**

Requires `auth.php`. `id` via `filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)`. Load the event and its shifts with `start_at > NOW()` ordered by `start_at`, each with `places_left` and whether `$uid` holds it confirmed. No event or no unstarted shift → `flash('That event is not available.'); redirect('events.php');`.

Layout and copy (in this order): `page_header($title)`, `show_flash()`, `When:` (window of unstarted shifts, `format_when`) and `Where:`; then if the member holds shifts here: `<p>You're registered for: 14:00–17:00, 17:00–20:00</p>`; then the form:
- `<fieldset><legend>Choose your shifts</legend>`, one line per shift, each with `<label for="shift-{id}">`:
  - held: no checkbox, text `{format_shift} — Registered`
  - full: `<input type="checkbox" id="shift-{id}" name="shift_ids[]" value="{id}" disabled>` + `{format_shift} — Full`
  - open: checkbox (attributes in exactly the order `name`, `value`, then `checked` if any) + `{format_shift} — {places_label(n, false)}`
- An open checkbox is `checked` when its id is in `take_choice($event_id)`, or when it is the only open shift and the member holds none.
- Hidden `event_id`, `csrf_field()`, `<button type="submit">Register for selected shifts</button>`. No open shift → omit the button.
- Then the description, then `<a href="events.php">Back to events</a>` and, if the member holds shifts here, ` | <a href="cancel.php?event_id=N">Withdraw</a>`.

- [ ] **Step 4: Run tests to verify T21 passes**

Run: `bash tests/run_tests.sh`
Expected: `PASS  T21`; T01–T06 still PASS.

- [ ] **Step 5: Commit**

```bash
git add ec-events/event.php tests/run_tests.sh
git commit -m "feat: event details page with shift checkboxes"
```

---

### Task 3: Registering for shifts

**Files:**
- Modify: `ec-events/book.php` (whole file)
- Modify: `tests/run_tests.sh` (T07–T10, T13, add T18–T20)

**Interfaces:**
- Consumes: `keep_choice` (Task 1), page `event.php` (Task 2), `format_shift`.
- Produces: `POST book.php` with `csrf`, `event_id`, `shift_ids[]`, optional `confirm_anyway=1`. Always redirects to `event.php?id=N` (except the clash page and an invalid event).

Copy:
- No shift ticked: flash `Please choose at least one shift.`
- Bad event, or any id not an unstarted shift of that event: flash `That event is not available.` → `events.php`
- Clash page: `page_header('Time clash')`, list each pair `{selected event title} {format_shift} overlaps {other title}: {format_when}`, text `Do you still want to register?`, form re-posting every `shift_ids[]` + `confirm_anyway=1` with button `Confirm anyway`, link `<a href="event.php?id=N">Change my shifts</a>`.
- Already held: flash `You are already booked on {list}. Nothing was booked.`
- Full: flash `Sorry, {list} just became full. Nothing was booked. Please check your choice and try again.`
- Success: flash `You're registered for: {list}` where `{list}` is `format_shift` values joined by `, `.

- [ ] **Step 1: Update T07–T10, T13 and add T18–T20**

```bash
# T07 DEMO004 registers for both shifts of event 1 (9 -> 7)
post u4 book.php "$EV/T07_booking_ok.html" "csrf=$(csrf_of u4)" "event_id=1" "shift_ids[]=1" "shift_ids[]=2"
get u4 events.php "$EV/T07_events_after.html"
left=$(left_of "$EV/T07_events_after.html" 'Welcome Fair Crew')
n=$($SQL "SELECT COUNT(*) FROM bookings WHERE user_id=4 AND shift_id IN (1,2) AND status='confirmed'")
[ "$left" = "7" ] && [ "$n" = "2" ] && grep -q 'registered for: 08:00–12:00, 12:00–17:00' "$EV/T07_booking_ok.html" \
 && [ "$(grep -c 'Registered' "$EV/T07_booking_ok.html")" -ge 2 ]
result T07 "Two shifts booked at once, 9 -> 7 places, both shown as Registered" $?

# T08 resubmit
post u4 book.php "$EV/T08_duplicate.html" "csrf=$(csrf_of u4)" "event_id=1" "shift_ids[]=1" "shift_ids[]=2"
n=$($SQL "SELECT COUNT(*) FROM bookings WHERE user_id=4 AND shift_id IN (1,2)")
[ "$n" = "2" ] && grep -q 'already booked' "$EV/T08_duplicate.html"
result T08 "Resubmitting does not create more rows" $?
```
T09: same structure as today, posting `"event_id=2" "shift_ids[]=3"`; DB check `WHERE shift_id=3 AND status='confirmed'`; winner grep `registered for`, loser grep `just became full`.
T10: DEMO001 posts `"event_id=4" "shift_ids[]=5"`; warning page must contain `Confirm anyway` and `Spring Concert Ushers`; then with `confirm_anyway=1`; DB `SELECT status FROM bookings WHERE user_id=1 AND shift_id=5` = `confirmed`.
T13: `"event_id=3" "shift_ids[]=4" "confirm_anyway=1"`; DB row check on `user_id=1 AND shift_id=4` = `1|confirmed|NULL`.
Add after T16 (DB is reset at the end only, so use fresh users/shifts):
```bash
# T18 all-or-nothing: shift 8 made full, DEMO006 picks 7 and 8
$SQL "UPDATE shifts SET capacity=1 WHERE shift_id=8; INSERT INTO bookings (user_id,shift_id,status,booked_at) VALUES (2,8,'confirmed',NOW())"
post u6 book.php "$EV/T18_all_or_nothing.html" "csrf=$(csrf_of u6)" "event_id=5" "shift_ids[]=7" "shift_ids[]=8" "confirm_anyway=1"
n=$($SQL "SELECT COUNT(*) FROM bookings WHERE user_id=6 AND shift_id IN (7,8) AND status='confirmed'")
[ "$n" = "0" ] && grep -q 'just became full' "$EV/T18_all_or_nothing.html" && grep -q 'Nothing was booked' "$EV/T18_all_or_nothing.html" \
 && grep -q 'value="7" checked' "$EV/T18_all_or_nothing.html"
result T18 "One full shift means nothing is booked; valid choice stays ticked" $?
$SQL "DELETE FROM bookings WHERE user_id=2 AND shift_id=8; UPDATE shifts SET capacity=3 WHERE shift_id=8"

# T19 shift from another event / junk ids
post u6 book.php "$EV/T19_wrong_event.html" "csrf=$(csrf_of u6)" "event_id=1" "shift_ids[]=3" "shift_ids[]=abc"
n=$($SQL "SELECT COUNT(*) FROM bookings WHERE user_id=6 AND shift_id=3")
[ "$n" = "0" ] && grep -q 'That event is not available' "$EV/T19_wrong_event.html"
result T19 "Shift id from another event is rejected" $?

# T20 nothing ticked
post u6 book.php "$EV/T20_no_shift.html" "csrf=$(csrf_of u6)" "event_id=1"
grep -q 'Please choose at least one shift' "$EV/T20_no_shift.html"
result T20 "Registering with no shift ticked shows an error" $?
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `bash tests/run_tests.sh`
Expected: FAIL for T07, T08, T09, T10, T13, T18, T19, T20.

- [ ] **Step 3: Rewrite `ec-events/book.php`**

Order: POST only → `check_csrf()` → read `event_id` (int) and `shift_ids[]` (`(array)`, `array_unique`) → empty: flash + `redirect("event.php?id=N")` → any value failing `FILTER_VALIDATE_INT`, or the set of unstarted shifts of `event_id` with those ids is smaller than the list: `That event is not available.` → `events.php` → clash check unless `confirm_anyway` (member's confirmed shifts in any event, excluding the chosen ids, with `start_at < chosen.end_at AND end_at > chosen.start_at`) → transaction.

Transaction (algorithm the tests do not fully fix):
```
SELECT shift_id, start_at, end_at, capacity FROM shifts WHERE shift_id IN (...) ORDER BY shift_id FOR UPDATE
if RACE_TEST_DELAY > 0: sleep
for each locked shift: started → not available; member already confirmed → $held[]; confirmed count >= capacity → $full[]
if $held or $full or started: rollBack; keep_choice(event_id, chosen minus held minus full); flash; redirect event.php?id=N
else INSERT ... ON DUPLICATE KEY UPDATE status='confirmed', booked_at=NOW(), cancelled_at=NULL, cancel_reason=NULL, is_late=0 per shift; commit
```
Held is reported before full if both occur. Keep the `try/catch` rollback-and-rethrow pattern from today.

- [ ] **Step 4: Run tests to verify they pass**

Run: `bash tests/run_tests.sh`
Expected: PASS for T01–T10, T13, T18–T21. T11, T12, T14–T16 may still FAIL until Task 4.

- [ ] **Step 5: Commit**

```bash
git add ec-events/book.php tests/run_tests.sh
git commit -m "feat: register for several shifts in one all-or-nothing transaction"
```

---

### Task 4: Withdraw and My bookings

**Files:**
- Modify: `ec-events/cancel.php` (whole file)
- Modify: `ec-events/my_bookings.php` (whole file)
- Modify: `tests/run_tests.sh` (T11, T12, T14–T16, add T17, T22)

**Interfaces:**
- Consumes: `format_shift`, `late_deadline`, `has_started`.
- Produces: `GET cancel.php?event_id=N[&shift_id=M]`, `POST cancel.php` with `csrf`, `event_id`, `shift_ids[]`, `reason`.

Copy: title `Withdraw`; event title + `format_when` window; one checkbox per held unstarted shift `{format_shift}` with its note — before deadline `Withdraw before {H:i on j M Y} to avoid a late cancellation.`, after `The deadline ({H:i on j M Y}) has passed. This will be recorded as a late cancellation.`; `<label for="reason">Reason for withdrawing (required)</label>`; button `Confirm withdrawal`; link `<a href="events.php">Keep my shifts</a>`. Errors: `Please choose at least one shift to withdraw from.`, `Please give a reason for withdrawing.`, `The reason must be 255 characters or fewer.` Flash: `Withdrawn from 2 shifts.` / `Withdrawn from 1 shift.`, plus ` (1 recorded as late)` when any is late. No held shift: flash `No booking found to cancel.` → `my_bookings.php`. My bookings started row: `Shift has started; it can no longer be cancelled.`

- [ ] **Step 1: Update T11, T12, T14–T16; add T17 and T22**

T11: GET `cancel.php?event_id=3` as u1; POST `"event_id=3" "shift_ids[]=4" "reason=   "` → page has `Please give a reason`, row `user_id=1 AND shift_id=4` still `confirmed`.
T12: POST same with `reason=Family commitment that evening`; `left_of` T12 page for Spring Concert Ushers = `1`; row = `cancelled|Family commitment that evening`.
T14: move **shift 7** instead of event 5 (`UPDATE shifts SET start_at=..., end_at=... WHERE shift_id=7`), book with `"event_id=5" "shift_ids[]=7" "confirm_anyway=1"`, withdraw with `"event_id=5" "shift_ids[]=7"`; read `is_late` on `user_id=6 AND shift_id=7`; restore with `UPDATE shifts SET start_at='2027-04-03 14:00:00', end_at='2027-04-03 17:00:00' WHERE shift_id=7`. T18 must run after this restore.
T15: DEMO003, `"event_id=1" "shift_ids[]=1" "reason=$long"`.
T16: DEMO004 posts `"event_id=3" "shift_ids[]=4" "reason=hack"`; before/after query `GROUP_CONCAT(... ) FROM bookings WHERE shift_id=4`; page has `No booking found`.
```bash
# T17 withdraw from one of two shifts (DEMO004 holds 1 and 2 from T07)
get u4 "cancel.php?event_id=1" "$EV/T17_withdraw_form.html"
grep -q 'value="1" checked' "$EV/T17_withdraw_form.html" && grep -q 'value="2" checked' "$EV/T17_withdraw_form.html"; pre=$?
post u4 cancel.php "$EV/T17_withdraw_one.html" "csrf=$(token "$EV/T17_withdraw_form.html")" "event_id=1" "shift_ids[]=2" "reason=Afternoon lecture"
row=$($SQL "SELECT GROUP_CONCAT(CONCAT(shift_id,':',status) ORDER BY shift_id) FROM bookings WHERE user_id=4 AND shift_id IN (1,2)")
[ "$pre" = "0" ] && [ "$row" = "1:confirmed,2:cancelled" ] && grep -q 'Withdrawn from 1 shift' "$EV/T17_withdraw_one.html"
result T17 "Withdrawing one shift keeps the other" $?

# T22 partly started event: shift 1 moved into the past for DEMO004
$SQL "UPDATE shifts SET start_at=NOW()-INTERVAL 1 HOUR, end_at=NOW()+INTERVAL 1 HOUR WHERE shift_id=1"
get u4 "cancel.php?event_id=1&shift_id=1" "$EV/T22_started_shift.html"
get u4 my_bookings.php "$EV/T22_my_bookings.html"
! grep -q 'value="1"' "$EV/T22_started_shift.html" && grep -q 'Shift has started' "$EV/T22_my_bookings.html"
result T22 "Started shift is neither offered nor withdrawable" $?
$SQL "UPDATE shifts SET start_at='2027-03-06 08:00:00', end_at='2027-03-06 12:00:00' WHERE shift_id=1"
```
(T22 runs after T17, so DEMO004 holds only shift 1 and the GET must end on `No booking found to cancel.` via `my_bookings.php`; the `! grep` still holds.)

- [ ] **Step 2: Run tests to verify they fail**

Run: `bash tests/run_tests.sh`
Expected: FAIL for T11, T12, T14, T15, T16, T17, T22.

- [ ] **Step 3: Rewrite `ec-events/cancel.php`**

Load the member's confirmed shifts of `event_id` with `start_at > NOW()` (join `shifts` + `events`). None → flash + `my_bookings.php`. Checkboxes are `<input type="checkbox" id="w-{id}" name="shift_ids[]" value="{id}"[ checked]>` (attributes in that order). GET: all ticked, or only `shift_id` if given and held. POST: `check_csrf()`, keep only submitted ids that are in the held set, validate (at least one, reason non-empty after `trim`, `mb_strlen <= 255`); on error re-show the form with the submitted ticks and the escaped reason (`aria-invalid`, `aria-describedby` as today). Valid: one transaction, per shift `UPDATE bookings SET status='cancelled', cancelled_at=NOW(), cancel_reason=?, is_late=? WHERE user_id=? AND shift_id=? AND status='confirmed'` with `is_late = new DateTime() >= late_deadline($shift['start_at'])`; flash; `redirect('events.php')`.

- [ ] **Step 4: Rewrite `ec-events/my_bookings.php`**

One row per confirmed shift, ordered by `shifts.start_at`. Columns `Event | Shift | Where | Cancellation`. Shift column uses `format_when(start, end)`. Cancellation: started → copy above; else `<a href="cancel.php?event_id=N&amp;shift_id=M" aria-label="Withdraw from {title}, {format_shift}">Withdraw</a><br><small>Withdraw before {H:i on j M Y} to avoid a late cancellation.</small>`.

- [ ] **Step 5: Run the full suite**

Run: `bash tests/run_tests.sh`
Expected: every line PASS (T01–T22 plus T05b), last line `Passed: 23   Failed: 0`, then `config.php RACE_TEST_DELAY reset to 0`.

- [ ] **Step 6: Commit**

```bash
git add ec-events/cancel.php ec-events/my_bookings.php tests/run_tests.sh
git commit -m "feat: withdraw from one or more shifts; per-shift My bookings"
```

---

### Task 5: README and header comment

**Files:**
- Modify: `ec-events/README.txt`
- Modify: `tests/run_tests.sh:2` (header comment says T01–T22)

- [ ] **Step 1: Update README**

Database line: "4 tables" (users, events, shifts, bookings). Demo accounts table "Existing booking" column: DEMO001/002 `Spring Concert Ushers (18:00–22:00)`, DEMO003 `Welcome Fair Crew (08:00–12:00)`. Files list: add `event.php  event details, choose shifts, Register button`; `events.php  upcoming events with places left, View details / Registered + Withdraw`; `book.php  clash warning + all-or-nothing shift booking`; `cancel.php  withdraw from chosen shifts with a required reason`.

- [ ] **Step 2: Run the full suite once more**

Run: `bash tests/run_tests.sh`
Expected: `Passed: 23   Failed: 0`.

- [ ] **Step 3: Commit**

```bash
git add ec-events/README.txt tests/run_tests.sh
git commit -m "docs: README for shift registration"
```
