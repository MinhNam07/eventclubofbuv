#!/bin/bash
# Automated run of test cases T01–T31 against the local site.
# Needs: PHP server on localhost:8000 serving ec-events/, MySQL root without password.
# Saves every HTML response to tests/evidence/ and prints PASS/FAIL per test.

BASE="http://localhost:8000"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
EV="$ROOT/tests/evidence"
TMP="$(mktemp -d)"
SQL="mysql -uroot ec_events -N -B -e"
PASS=0; FAIL=0

rm -rf "$EV"; mkdir -p "$EV"
mysql -uroot < "$ROOT/ec-events/database.sql"   # start from clean data

result() {   # result ID "description" condition(0/1)
  if [ "$3" = "0" ]; then echo "PASS  $1  $2"; PASS=$((PASS+1)); else echo "FAIL  $1  $2"; FAIL=$((FAIL+1)); fi
}
jar() { echo "$TMP/$1.jar"; }
token() { grep -o 'name="csrf" value="[^"]*"' "$1" | head -1 | sed 's/.*value="//;s/"$//'; }
get() {   # get JAR PATH OUTFILE
  curl -s -L -b "$(jar $1)" -c "$(jar $1)" "$BASE/$2" -o "$3"
}
post() {  # post JAR PATH OUTFILE field=value ...
  local j=$1 p=$2 o=$3; shift 3
  local args=()
  for kv in "$@"; do args+=(--data-urlencode "$kv"); done
  curl -s -L -b "$(jar $j)" -c "$(jar $j)" "${args[@]}" "$BASE/$p" -o "$o"
}
login() { # login JAR STUDENT_ID PASSWORD OUTFILE
  get "$1" login.php "$TMP/l.html"
  post "$1" login.php "$4" "csrf=$(token "$TMP/l.html")" "student_id=$2" "password=$3"
}
activate() { # activate JAR STUDENT_ID PASSWORD CONFIRM OUTFILE
  get "$1" activate.php "$TMP/a.html"
  post "$1" activate.php "$5" "csrf=$(token "$TMP/a.html")" "student_id=$2" "password=$3" "password_confirm=$4"
}
GENERIC='This Student ID cannot be activated'
csrf_of() { get "$1" "event.php?id=1" "$TMP/t_$1.html"; token "$TMP/t_$1.html"; }
has() { grep -q -- "$2" "$1"; echo $?; }
hasnot() { grep -q -- "$2" "$1"; [ $? -eq 0 ] && echo 1 || echo 0; }
left_of() { grep -A8 "<h2>$2</h2>" "$1" | grep -oE '[0-9]+ (shift )?places? left' | grep -oE '^[0-9]+'; }

# T01 correct login
login u4 DEMO004 'Demo@2026' "$EV/T01_login_ok.html"
result T01 "Correct login reaches Available events" "$(has "$EV/T01_login_ok.html" '<h1>Available events</h1>')"

# T02 wrong password
login x DEMO004 'wrong' "$EV/T02_wrong_password.html"
result T02 "Wrong password shows generic error" "$(has "$EV/T02_wrong_password.html" 'Incorrect Student ID or password')"

# T03 unknown student id
login y XYZ999 'Demo@2026' "$EV/T03_unknown_id.html"
result T03 "Unknown Student ID shows the same error" "$(has "$EV/T03_unknown_id.html" 'Incorrect Student ID or password')"

# T04 not logged in
curl -s -o /dev/null -w '%{redirect_url}' "$BASE/events.php" > "$TMP/r"
curl -s -L "$BASE/events.php" -o "$EV/T04_not_logged_in.html"
grep -q 'login.php$' "$TMP/r"; result T04 "events.php without login redirects to login.php ($(cat $TMP/r))" $?

# T05 full event hidden
cp "$EV/T01_login_ok.html" "$EV/T05_full_event_hidden.html"
result T05 "Full Spring Concert Ushers hidden for DEMO004" "$(hasnot "$EV/T05_full_event_hidden.html" 'Spring Concert Ushers')"
login u1 DEMO001 'Demo@2026' "$EV/T05_registered_full.html"
grep -A10 '<h2>Spring Concert Ushers</h2>' "$EV/T05_registered_full.html" | grep -q 'Registered' && \
grep -A10 '<h2>Spring Concert Ushers</h2>' "$EV/T05_registered_full.html" | grep -q 'cancel.php?event_id=3'
result T05b "Full event still listed for DEMO001 with Registered + Withdraw" $?

# T06 places left match DB
ok=0
for id in 1 2 4 5; do
  title=$($SQL "SELECT title FROM events WHERE event_id=$id")
  left=$($SQL "SELECT SUM(s.capacity-(SELECT COUNT(*) FROM bookings b WHERE b.shift_id=s.shift_id AND b.status='confirmed')) FROM shifts s WHERE s.event_id=$id AND s.start_at>NOW()")
  page=$(left_of "$EV/T01_login_ok.html" "$title")
  echo "      event $id: page=$page db=$left"
  [ "$page" = "$left" ] || ok=1
done
result T06 "Places left on page match SELECT COUNT(*)" $ok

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

# T07 DEMO004 registers for both shifts of event 1 (9 -> 7)
post u4 book.php "$EV/T07_booking_ok.html" "csrf=$(csrf_of u4)" "event_id=1" "shift_ids[]=1" "shift_ids[]=2"
get u4 events.php "$EV/T07_events_after.html"
left=$(left_of "$EV/T07_events_after.html" 'Welcome Fair Crew')
n=$($SQL "SELECT COUNT(*) FROM bookings WHERE user_id=4 AND shift_id IN (1,2) AND status='confirmed'")
echo "      places left now: $left; confirmed rows: $n"
[ "$left" = "7" ] && [ "$n" = "2" ] && grep -q 'registered for: 08:00–12:00, 12:00–17:00' "$EV/T07_booking_ok.html" && grep -q 'Registration complete' "$EV/T07_booking_ok.html" \
 && [ "$(grep -c 'Registered' "$EV/T07_booking_ok.html")" -ge 2 ]
result T07 "Two shifts booked at once, 9 -> 7 places, both shown as Registered" $?

# T08 resubmit
post u4 book.php "$EV/T08_duplicate.html" "csrf=$(csrf_of u4)" "event_id=1" "shift_ids[]=1" "shift_ids[]=2"
n=$($SQL "SELECT COUNT(*) FROM bookings WHERE user_id=4 AND shift_id IN (1,2)")
echo "      rows for (DEMO004, shifts 1,2): $n"
[ "$n" = "2" ] && grep -q 'already booked' "$EV/T08_duplicate.html"
result T08 "Resubmitting does not create more rows" $?

# T09 race for the last place (event 2, capacity 1)
sed -i '' "s/define('RACE_TEST_DELAY', 0);/define('RACE_TEST_DELAY', 5);/" "$ROOT/ec-events/config.php"
login u6 DEMO006 'Demo@2026' "$TMP/l6.html"
t4=$(csrf_of u4); t6=$(csrf_of u6)
post u4 book.php "$EV/T09_race_DEMO004.html" "csrf=$t4" "event_id=2" "shift_ids[]=3" &
sleep 1
post u6 book.php "$EV/T09_race_DEMO006.html" "csrf=$t6" "event_id=2" "shift_ids[]=3" &
wait
sed -i '' "s/define('RACE_TEST_DELAY', 5);/define('RACE_TEST_DELAY', 0);/" "$ROOT/ec-events/config.php"
n=$($SQL "SELECT COUNT(*) FROM bookings WHERE shift_id=3 AND status='confirmed'")
winners=$(grep -l 'registered for' "$EV"/T09_race_*.html | wc -l | tr -d ' ')
losers=$(grep -l 'just became full' "$EV"/T09_race_*.html | wc -l | tr -d ' ')
echo "      confirmed rows=$n winners=$winners losers=$losers"
[ "$n" = "1" ] && [ "$winners" = "1" ] && [ "$losers" = "1" ]
result T09 "Only one of two simultaneous bookings gets the last place" $?

# T10 clash warning (DEMO001 books event 4, overlaps event 3)
login u1 DEMO001 'Demo@2026' "$TMP/l1.html"
post u1 book.php "$EV/T10_clash_warning.html" "csrf=$(csrf_of u1)" "event_id=4" "shift_ids[]=5"
w=$(has "$EV/T10_clash_warning.html" 'Confirm anyway')
post u1 book.php "$EV/T10_confirm_anyway.html" "csrf=$(csrf_of u1)" "event_id=4" "shift_ids[]=5" "confirm_anyway=1"
s=$($SQL "SELECT status FROM bookings WHERE user_id=1 AND shift_id=5")
[ "$w" = "0" ] && grep -q 'Spring Concert Ushers' "$EV/T10_clash_warning.html" && [ "$s" = "confirmed" ]
result T10 "Clash warning shown; Confirm anyway books it" $?

# T11 withdraw without a reason
get u1 "cancel.php?event_id=3" "$EV/T11_cancel_form.html"
post u1 cancel.php "$EV/T11_empty_reason.html" "csrf=$(token "$EV/T11_cancel_form.html")" "event_id=3" "shift_ids[]=4" "reason=   "
s=$($SQL "SELECT status FROM bookings WHERE user_id=1 AND shift_id=4")
grep -q 'Please give a reason' "$EV/T11_empty_reason.html" && [ "$s" = "confirmed" ]
result T11 "Empty reason rejected, booking kept" $?

# T12 successful withdrawal; event 3 reappears with 1 place
post u1 cancel.php "$EV/T12_cancel_ok.html" "csrf=$(token "$EV/T11_cancel_form.html")" "event_id=3" "shift_ids[]=4" "reason=Family commitment that evening"
get u4 events.php "$EV/T12_events_after_cancel.html"
left=$(left_of "$EV/T12_events_after_cancel.html" 'Spring Concert Ushers')
row=$($SQL "SELECT CONCAT(status,'|',cancel_reason) FROM bookings WHERE user_id=1 AND shift_id=4")
echo "      event 3 places left=$left; DB row: $row"
[ "$left" = "1" ] && [ "$row" = "cancelled|Family commitment that evening" ]
result T12 "Withdrawn with reason; event 3 back with 1 place" $?

# T13 rebook after cancel
post u1 book.php "$EV/T13_rebook.html" "csrf=$(csrf_of u1)" "event_id=3" "shift_ids[]=4" "confirm_anyway=1"
row=$($SQL "SELECT CONCAT(COUNT(*),'|',MAX(status),'|',IFNULL(MAX(cancel_reason),'NULL')) FROM bookings WHERE user_id=1 AND shift_id=4")
echo "      rows|status|reason: $row"
[ "$row" = "1|confirmed|NULL" ]
result T13 "Rebooking reuses the same single row" $?

# T14 on-time vs late cancellation (shift 7 moved temporarily)
$SQL "UPDATE shifts SET start_at = DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 10 HOUR,
                        end_at   = DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 12 HOUR WHERE shift_id=7"
post u6 book.php "$TMP/b.html" "csrf=$(csrf_of u6)" "event_id=5" "shift_ids[]=7" "confirm_anyway=1"
get u6 "cancel.php?event_id=5" "$EV/T14_ontime_form.html"
post u6 cancel.php "$EV/T14_ontime_cancel.html" "csrf=$(token "$EV/T14_ontime_form.html")" "event_id=5" "shift_ids[]=7" "reason=On-time test"
a=$($SQL "SELECT is_late FROM bookings WHERE user_id=6 AND shift_id=7")
$SQL "UPDATE shifts SET start_at = NOW() + INTERVAL 2 HOUR, end_at = NOW() + INTERVAL 4 HOUR WHERE shift_id=7"
post u6 book.php "$TMP/b.html" "csrf=$(csrf_of u6)" "event_id=5" "shift_ids[]=7" "confirm_anyway=1"
get u6 "cancel.php?event_id=5" "$EV/T14_late_form.html"
post u6 cancel.php "$EV/T14_late_cancel.html" "csrf=$(token "$EV/T14_late_form.html")" "event_id=5" "shift_ids[]=7" "reason=Late test"
b=$($SQL "SELECT is_late FROM bookings WHERE user_id=6 AND shift_id=7")
echo "      is_late on-time=$a late=$b"
[ "$a" = "0" ] && [ "$b" = "1" ] && grep -q 'late cancellation' "$EV/T14_late_form.html"
result T14 "is_late = 0 before the deadline, 1 after it" $?
$SQL "UPDATE shifts SET start_at='2027-04-03 14:00:00', end_at='2027-04-03 17:00:00' WHERE shift_id=7"

# T15 XSS in the cancel reason (DEMO003 cancels event 1)
login u3 DEMO003 'Demo@2026' "$TMP/l3.html"
get u3 "cancel.php?event_id=1" "$TMP/c3.html"
# Reason over 255 chars so the form is shown again with the typed text in it.
long="<script>alert(1)</script>$(printf 'x%.0s' $(seq 1 240))"
post u3 cancel.php "$EV/T15_xss.html" "csrf=$(token "$TMP/c3.html")" "event_id=1" "shift_ids[]=1" "reason=$long"
grep -q '&lt;script&gt;alert(1)&lt;/script&gt;' "$EV/T15_xss.html" && ! grep -q '<script>alert(1)' "$EV/T15_xss.html"
result T15 "Script in reason is shown as text, not run" $?

# T16 withdraw someone else's booking (DEMO004 tries shift 4, which DEMO002 holds)
before=$($SQL "SELECT GROUP_CONCAT(CONCAT(user_id,':',status) ORDER BY user_id) FROM bookings WHERE shift_id=4")
get u4 "cancel.php?event_id=3" "$EV/T16_other_booking_get.html"
post u4 cancel.php "$EV/T16_other_booking_post.html" "csrf=$(csrf_of u4)" "event_id=3" "shift_ids[]=4" "reason=hack"
after=$($SQL "SELECT GROUP_CONCAT(CONCAT(user_id,':',status) ORDER BY user_id) FROM bookings WHERE shift_id=4")
echo "      shift 4 bookings before=$before after=$after"
[ "$before" = "$after" ] && grep -q 'No booking found' "$EV/T16_other_booking_post.html"
result T16 "Cannot withdraw a booking that is not yours" $?

# T22 partly started event: shift 1 moved into the past for DEMO004 (who holds shifts 1 and 2 from T07)
$SQL "UPDATE shifts SET start_at=NOW()-INTERVAL 1 HOUR, end_at=NOW()+INTERVAL 1 HOUR WHERE shift_id=1"
get u4 "cancel.php?event_id=1" "$EV/T22_started_shift.html"
get u4 my_bookings.php "$EV/T22_my_bookings.html"
grep -q 'name="shift_ids\[\]" value="2"' "$EV/T22_started_shift.html" && ! grep -q 'name="shift_ids\[\]" value="1"' "$EV/T22_started_shift.html" && grep -q 'Shift has started' "$EV/T22_my_bookings.html"
result T22 "Started shift is neither offered nor withdrawable" $?
$SQL "UPDATE shifts SET start_at='2027-03-06 08:00:00', end_at='2027-03-06 12:00:00' WHERE shift_id=1"

# T17 withdraw from one of two shifts (DEMO004 holds 1 and 2 from T07)
get u4 "cancel.php?event_id=1" "$EV/T17_withdraw_form.html"
grep -q 'value="1" checked' "$EV/T17_withdraw_form.html" && grep -q 'value="2" checked' "$EV/T17_withdraw_form.html"; pre=$?
post u4 cancel.php "$EV/T17_withdraw_one.html" "csrf=$(token "$EV/T17_withdraw_form.html")" "event_id=1" "shift_ids[]=2" "reason=Afternoon lecture"
row=$($SQL "SELECT GROUP_CONCAT(CONCAT(shift_id,':',status) ORDER BY shift_id) FROM bookings WHERE user_id=4 AND shift_id IN (1,2)")
[ "$pre" = "0" ] && [ "$row" = "1:confirmed,2:cancelled" ] && grep -q 'Withdrawn from 1 shift' "$EV/T17_withdraw_one.html"
result T17 "Withdrawing one shift keeps the other" $?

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
post u6 book.php "$EV/T19_wrong_event_only.html" "csrf=$(csrf_of u6)" "event_id=1" "shift_ids[]=3"
n2=$($SQL "SELECT COUNT(*) FROM bookings WHERE user_id=6 AND shift_id=3")
[ "$n" = "0" ] && [ "$n2" = "0" ] && grep -q 'That event is not available' "$EV/T19_wrong_event.html" \
 && grep -q 'That event is not available' "$EV/T19_wrong_event_only.html"
result T19 "Shift id from another event is rejected (with and without junk id)" $?

# T20 nothing ticked
post u6 book.php "$EV/T20_no_shift.html" "csrf=$(csrf_of u6)" "event_id=1"
grep -q 'Please choose at least one shift' "$EV/T20_no_shift.html"
result T20 "Registering with no shift ticked shows an error" $?

# T23 not-yet-activated member cannot log in
login u8 DEMO008 'Anything1' "$EV/T23_not_activated_login.html"
n=$($SQL "SELECT COUNT(*) FROM users WHERE student_id='DEMO008' AND password_hash IS NULL")
[ "$n" = "1" ] && grep -q 'Incorrect Student ID or password' "$EV/T23_not_activated_login.html" \
 && ! grep -qE 'Deprecated|Warning' "$EV/T23_not_activated_login.html"
result T23 "Member without a password gets the normal login error" $?

# T24 login page links to activation; activation succeeds and greets with name + department
get z login.php "$EV/T24_login_link.html"
activate a7 DEMO007 'NewPass#7' 'NewPass#7' "$EV/T24_activate_ok.html"
grep -q 'href="activate.php"' "$EV/T24_login_link.html" \
 && grep -q '<h1>Available events</h1>' "$EV/T24_activate_ok.html" \
 && grep -q 'Welcome, Demo Member Seven (Media). Your password has been set.' "$EV/T24_activate_ok.html" \
 && grep -q 'Log out (Demo Member Seven)' "$EV/T24_activate_ok.html"
result T24 "DEMO007 sets a password and lands on events with a welcome" $?

# T25 the new password works; activating again is refused and the password is unchanged
get a7 logout.php "$TMP/o.html"
login n7 DEMO007 'NewPass#7' "$EV/T25_login_new_password.html"
activate r7 DEMO007 'Other#Pass1' 'Other#Pass1' "$EV/T25_activate_again.html"
login m7 DEMO007 'NewPass#7' "$TMP/again.html"
grep -q '<h1>Available events</h1>' "$EV/T25_login_new_password.html" \
 && grep -q "$GENERIC" "$EV/T25_activate_again.html" \
 && grep -q '<h1>Available events</h1>' "$TMP/again.html"
result T25 "New password logs in; second activation refused, password kept" $?

# T26 an already-active demo account and an unknown ID get the identical message
activate d1 DEMO001 'Hijack#123' 'Hijack#123' "$EV/T26_activate_existing.html"
activate dx XYZ999 'Hijack#123' 'Hijack#123' "$EV/T26_activate_unknown.html"
login c1 DEMO001 'Demo@2026' "$TMP/d1.html"
grep -q "$GENERIC" "$EV/T26_activate_existing.html" && grep -q "$GENERIC" "$EV/T26_activate_unknown.html" \
 && grep -q '<h1>Available events</h1>' "$TMP/d1.html"
result T26 "Existing and unknown IDs get the same refusal; DEMO001 password unchanged" $?

# T27 mismatched or short passwords are rejected and nothing is saved
activate p8 DEMO008 'LongEnough1' 'LongEnough2' "$EV/T27_mismatch.html"
activate q8 DEMO008 'short1' 'short1' "$EV/T27_too_short.html"
n=$($SQL "SELECT COUNT(*) FROM users WHERE student_id='DEMO008' AND password_hash IS NULL")
[ "$n" = "1" ] && grep -q 'Passwords do not match' "$EV/T27_mismatch.html" \
 && grep -q 'at least 8 characters' "$EV/T27_too_short.html"
result T27 "Mismatch and short password rejected; DEMO008 still not activated" $?

# T31 password hardening (DEMO008 is still not activated here)
get h8 activate.php "$TMP/h.html"
curl -s -L -b "$(jar h8)" -c "$(jar h8)" --data "csrf=$(token "$TMP/h.html")&student_id=DEMO008&password=abcdefgh%00&password_confirm=abcdefgh%00" "$BASE/activate.php" -o "$EV/T31_nul_byte.html"
long=$(printf 'a%.0s' $(seq 73))
activate h8 DEMO008 "$long" "$long" "$EV/T31_too_long.html"
activate h8 DEMO008 'ééééééé' 'ééééééé' "$EV/T31_multibyte_short.html"
activate h8 DEMO008 '        ' '        ' "$EV/T31_only_spaces.html"
n=$($SQL "SELECT COUNT(*) FROM users WHERE student_id='DEMO008' AND password_hash IS NULL")
[ "$n" = "1" ] \
 && grep -q 'invalid character' "$EV/T31_nul_byte.html" && ! grep -qE 'Fatal|ValueError' "$EV/T31_nul_byte.html" \
 && grep -q '72 characters or fewer' "$EV/T31_too_long.html" \
 && grep -q 'at least 8 characters' "$EV/T31_multibyte_short.html" \
 && grep -q 'cannot be only spaces' "$EV/T31_only_spaces.html"
result T31 "NUL byte, over 72 bytes, 7 accented letters and only spaces are all rejected" $?

# T28 surrounding spaces in the Student ID are ignored
activate s8 ' DEMO008 ' 'Spaces#888' 'Spaces#888' "$EV/T28_trimmed_id.html"
grep -q 'Welcome, Demo Member Eight (Logistics)' "$EV/T28_trimmed_id.html"
result T28 "Student ID with spaces around it activates" $?

# T29 a logged-in member opening activate.php is sent to events
get u4 activate.php "$EV/T29_logged_in.html"
get anon activate.php "$TMP/anon.html"
grep -q '<h1>Available events</h1>' "$EV/T29_logged_in.html" && grep -q '<h1>Set your password</h1>' "$TMP/anon.html"
result T29 "activate.php redirects a logged-in member to events" $?

# T30 missing CSRF token is refused
post z activate.php "$EV/T30_no_csrf.html" "student_id=DEMO008" "password=NoToken#1" "password_confirm=NoToken#1"
grep -q 'This form has expired' "$EV/T30_no_csrf.html" && ! grep -q 'Welcome,' "$EV/T30_no_csrf.html"
result T30 "Activation without CSRF token does nothing" $?

echo
echo "Passed: $PASS   Failed: $FAIL"
mysql -uroot < "$ROOT/ec-events/database.sql"   # leave clean data behind
grep -q "RACE_TEST_DELAY', 0" "$ROOT/ec-events/config.php" && echo "config.php RACE_TEST_DELAY reset to 0"
rm -rf "$TMP"
