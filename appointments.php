<?php
// FEATURE 1 - Appointment booking: students INSERT a booking, everyone SELECTs the list
require 'includes/auth.php'; require 'includes/layout.php';
require_login();
$u = user(); $err = '';
$reasons = rows($conn, "SELECT reason_id, reason_name, provider FROM visit_reasons ORDER BY reason_id");
$providerOf = array_column($reasons, 'provider', 'reason_id');
$slots = clinic_slots();
$schedule = [];
foreach (rows($conn, "SELECT provider, weekday, start_time, end_time FROM provider_schedules ORDER BY weekday") as $r) {
    $schedule[$r['provider']][(int)$r['weekday']] = ['s' => substr($r['start_time'], 0, 5), 'e' => substr($r['end_time'], 0, 5), 'label' => show_time($r['start_time']) . ' to ' . show_time($r['end_time'])];
}
// DELETE: staff can delete any booking, a student can only cancel their own upcoming booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    if ($u['role'] === 'admin') {
        $s = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ?");
        $s->bind_param('i', $_POST['delete']);
    } else {
        $s = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ? AND user_id = ? AND appointment_date >= CURDATE()");
        $s->bind_param('ii', $_POST['delete'], $u['id']);
    }
    $s->execute();
    flash($u['role'] === 'admin' ? 'Appointment deleted.' : 'Your booking was cancelled.');
    redirect('appointments.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $u['role'] === 'student') {
    $date = $_POST['appointment_date'] ?? ''; $rid = (int)($_POST['reason_id'] ?? 0); $time = $_POST['appointment_time'] ?? '';
    $prov = $providerOf[$rid] ?? null;
    $win = ($prov && valid_date($date)) ? ($schedule[$prov][(int)date('N', strtotime($date))] ?? null) : null;
    if (!valid_date($date) || $date < date('Y-m-d')) $err = 'Pick a valid date from today onward.';
    elseif (!is_weekday($date)) $err = 'The clinic is closed on weekends.';
    elseif (!isset($slots[$time])) $err = 'Choose a time for your visit.';
    elseif (!$prov) $err = 'Choose a reason for your visit.';
    elseif (!$win) $err = "The $prov is not available on that day.";
    elseif ($time < $win['s'] || $time >= $win['e']) $err = "The $prov is not available at that time.";
    elseif (count_of($conn, "SELECT COUNT(*) FROM appointments WHERE user_id = ? AND appointment_date = ?", 'is', [$u['id'], $date]) > 0) $err = 'You already have a visit on that day.';
    elseif (count_of($conn, "SELECT COUNT(*) FROM appointments WHERE appointment_date = ? AND appointment_time = ?", 'ss', [$date, $time . ':00']) > 0) $err = 'That time is already booked. Please pick another.';
    else {
        $queue = array_search($time, array_keys($slots)) + 1; $at = $time . ':00';
        try {
            $s = $conn->prepare("INSERT INTO appointments (user_id, reason_id, appointment_date, appointment_time, queue_number) VALUES (?, ?, ?, ?, ?)");
            $s->bind_param('iissi', $u['id'], $rid, $date, $at, $queue);
            $s->execute();
            flash("Visit booked for {$slots[$time]}. Your queue number is $queue.");
            redirect('appointments.php');
        } catch (mysqli_sql_exception $ex) { $err = 'That time was just taken. Please pick another.'; }
    }
}
$booked = []; $mine = [];
if ($u['role'] === 'student') {
    foreach (rows($conn, "SELECT user_id, appointment_date, appointment_time FROM appointments WHERE appointment_date >= CURDATE()") as $b) {
        $booked[$b['appointment_date']][] = substr((string)$b['appointment_time'], 0, 5);
        if ((int)$b['user_id'] === $u['id']) $mine[] = $b['appointment_date'];
    }
}
$sql = "SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.queue_number, a.status, r.reason_name, u.full_name FROM appointments a
        JOIN visit_reasons r ON r.reason_id = a.reason_id JOIN users u ON u.user_id = a.user_id ";
$list = $u['role'] === 'admin'
    ? rows($conn, $sql . "WHERE a.appointment_date >= CURDATE() ORDER BY a.appointment_date, a.appointment_time")
    : rows($conn, $sql . "WHERE a.user_id = ? ORDER BY a.appointment_date DESC, a.appointment_time", 'i', [$u['id']]);
page_start('Appointments'); ?>
<section class="wrap"><h2>Appointments</h2>
<?php if ($u['role'] === 'student'): ?>
<form class="card" method="post"><h3>Book a visit</h3><div class="bookGrid"><div>
<div class="calHead"><button type="button" id="prevMonth" aria-label="Previous month">&lsaquo;</button><h3 id="monthName"></h3><button type="button" id="nextMonth" aria-label="Next month">&rsaquo;</button></div>
<div class="week"><span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span></div>
<div class="grid" id="grid"></div>
<div class="legend"><span><i class="open"></i>Open</span><span><i class="full"></i>Full</span><span><i class="closed"></i>Closed</span><span><i class="mine"></i>Your visit</span></div>
<p class="hint">Each dot is one of the 10 time slots in a day. A red dot means that time is already booked.</p></div>
<div><label for="reason_id">Reason for visit</label><select id="reason_id" name="reason_id"><option value="">Choose...</option>
<?php foreach ($reasons as $r): ?><option value="<?= $r['reason_id'] ?>"<?= (int)($_POST['reason_id'] ?? 0) === (int)$r['reason_id'] ? ' selected' : '' ?>><?= e($r['reason_name']) ?></option><?php endforeach; ?></select>
<div class="sched" id="sched"></div>
<p>Selected date</p><p class="big" id="pickedLabel"></p>
<input type="hidden" id="appointment_date" name="appointment_date" value="<?= e($_POST['appointment_date'] ?? '') ?>">
<label for="appointment_time">Time</label><select id="appointment_time" name="appointment_time"></select>
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Book this visit</button></div></div></form>
<?php endif; ?>
<div class="card"><h3><?= $u['role'] === 'admin' ? 'Upcoming bookings' : 'My appointments' ?></h3>
<?php if ($list): ?><table><tr><th>Date</th><th>Time</th><?= $u['role'] === 'admin' ? '<th>Student</th>' : '' ?><th>Reason</th><th>Queue</th><th>Status</th><th></th></tr>
<?php foreach ($list as $a): $st = ($a['status'] === 'Upcoming' && $a['appointment_date'] < date('Y-m-d')) ? 'Completed' : $a['status']; ?>
<tr><td><?= date('M j, Y', strtotime($a['appointment_date'])) ?></td><td><?= show_time($a['appointment_time']) ?></td><?= $u['role'] === 'admin' ? '<td>' . e($a['full_name']) . '</td>' : '' ?><td><?= e($a['reason_name']) ?></td><td><?= $a['queue_number'] ?></td><td><?= $st ?></td><td><?php if ($u['role'] === 'admin' || $a['appointment_date'] >= date('Y-m-d')): ?><form method="post" onsubmit="return confirm('<?= $u['role'] === 'admin' ? 'Delete' : 'Cancel' ?> this appointment?')"><input type="hidden" name="delete" value="<?= $a['appointment_id'] ?>"><button class="btn ghost" type="submit"><?= $u['role'] === 'admin' ? 'Delete' : 'Cancel' ?></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></table><?php else: ?><p>No appointments yet.</p><?php endif; ?></div></section>
<?php if ($u['role'] === 'student'): ?>
<script>
const booked = <?= json_encode($booked) ?>, mine = <?= json_encode($mine) ?>, slots = <?= json_encode($slots) ?>;
const schedule = <?= json_encode($schedule) ?>, providerOf = <?= json_encode($providerOf) ?>;
const dayNames = ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const total = Object.keys(slots).length;
const today = new Date(); today.setHours(0, 0, 0, 0);
const dateInput = document.getElementById('appointment_date'), timeSelect = document.getElementById('appointment_time');
const grid = document.getElementById('grid'), monthTitle = document.getElementById('monthName'), pickedLabel = document.getElementById('pickedLabel');
const prevBtn = document.getElementById('prevMonth'), nextBtn = document.getElementById('nextMonth');
const reasonSelect = document.getElementById('reason_id'), schedBox = document.getElementById('sched');
let picked = dateInput.value, chosenTime = <?= json_encode($_POST['appointment_time'] ?? '') ?>;
let provider = providerOf[reasonSelect.value] || '';
let shown = picked ? new Date(picked + 'T00:00:00') : today;
shown = new Date(shown.getFullYear(), shown.getMonth(), 1);
const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
const windowOf = dt => (schedule[provider] || {})[dt.getDay() || 7] || null;
const inWindow = (win, k) => !provider || (win && k >= win.s && k < win.e);

function showSchedule() {
  if (!provider) { schedBox.innerHTML = '<p class="hint">Choose a reason to see when the doctor or dentist is available.</p>'; return; }
  const s = schedule[provider] || {};
  const lines = Object.keys(s).map(n => '<div><span>' + dayNames[n] + '</span><span>' + s[n].label + '</span></div>');
  schedBox.innerHTML = '<b>' + provider + ' availability</b>' + (lines.length ? lines.join('') : '<p class="hint">No schedule has been set yet.</p>');
}
function showPicked() {
  pickedLabel.textContent = picked ? new Date(picked + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) : 'None yet';
}
function fillTimes() {
  const taken = booked[picked] || [], win = picked ? windowOf(new Date(picked + 'T00:00:00')) : null;
  let html = '<option value="">' + (picked ? 'Choose...' : 'Pick a date first') + '</option>';
  if (picked) for (const k in slots) {
    const t = taken.includes(k), out = !inWindow(win, k);
    html += '<option value="' + k + '"' + (t || out ? ' disabled' : '') + '>' + slots[k] + (t ? ' (booked)' : out ? ' (unavailable)' : '') + '</option>';
  }
  timeSelect.innerHTML = html;
  timeSelect.disabled = !picked;
  const opt = [...timeSelect.options].find(o => o.value === chosenTime);
  if (chosenTime && opt && !opt.disabled) timeSelect.value = chosenTime; else chosenTime = '';
}
function draw() {
  const y = shown.getFullYear(), m = shown.getMonth();
  monthTitle.textContent = shown.toLocaleString('en-US', { month: 'long', year: 'numeric' });
  prevBtn.disabled = y === today.getFullYear() && m === today.getMonth();
  let html = '<div></div>'.repeat(new Date(y, m, 1).getDay());
  for (let d = 1; d <= new Date(y, m + 1, 0).getDate(); d++) {
    const dt = new Date(y, m, d), key = iso(dt), n = (booked[key] || []).length, dow = dt.getDay();
    const win = windowOf(dt), taken = booked[key] || [];
    const free = Object.keys(slots).filter(k => !taken.includes(k) && inWindow(win, k)).length;
    const closed = dow === 0 || dow === 6 || dt < today, off = !!provider && !win, own = mine.includes(key), full = free === 0;
    let cls = 'day', note = free + ' left';
    if (closed) { cls += ' closed'; note = 'Closed'; }
    else if (off) { cls += ' closed'; note = 'No ' + provider.toLowerCase(); }
    else if (full) { cls += ' full'; note = 'Full'; }
    else cls += ' open';
    if (own) { cls += ' mine'; note = 'Yours'; }
    if (key === picked) cls += ' picked';
    let dots = '';
    for (let i = 0; i < total; i++) dots += '<span' + (i < n ? ' class="on"' : '') + '></span>';
    html += '<button type="button" class="' + cls + '" data-day="' + key + '"' + (closed || off || full || own ? ' disabled' : '') + '><b>' + d + '</b><span class="dots">' + dots + '</span><small>' + note + '</small></button>';
  }
  grid.innerHTML = html;
}
grid.onclick = e => {
  const b = e.target.closest('.day');
  if (!b || b.disabled) return;
  picked = b.dataset.day; dateInput.value = picked; chosenTime = '';
  showPicked(); fillTimes(); draw();
};
reasonSelect.onchange = () => {
  provider = providerOf[reasonSelect.value] || '';
  if (picked && provider && !windowOf(new Date(picked + 'T00:00:00'))) { picked = ''; dateInput.value = ''; chosenTime = ''; }
  showSchedule(); showPicked(); fillTimes(); draw();
};
timeSelect.onchange = () => chosenTime = timeSelect.value;
prevBtn.onclick = () => { shown = new Date(shown.getFullYear(), shown.getMonth() - 1, 1); draw(); };
nextBtn.onclick = () => { shown = new Date(shown.getFullYear(), shown.getMonth() + 1, 1); draw(); };
showSchedule(); showPicked(); fillTimes(); draw();
</script>
<?php endif; ?>
<?php page_end();