<?php
// FEATURE 1 - Appointment booking: students INSERT a booking, everyone SELECTs the list
require 'includes/auth.php'; require 'includes/layout.php';
require_login();
$u = user(); $err = '';
$reasons = rows($conn, "SELECT reason_id, reason_name FROM visit_reasons ORDER BY reason_id");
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
    $date = $_POST['appointment_date'] ?? ''; $rid = (int)($_POST['reason_id'] ?? 0);
    if (!valid_date($date) || $date < date('Y-m-d')) $err = 'Pick a valid date from today onward.';
    elseif (!is_weekday($date)) $err = 'The clinic is closed on weekends.';
    elseif (!in_array($rid, array_column($reasons, 'reason_id'))) $err = 'Choose a reason for your visit.';
    else {
        $next = count_of($conn, "SELECT COALESCE(MAX(queue_number), 0) + 1 FROM appointments WHERE appointment_date = ?", 's', [$date]);
        if ($next > 10) $err = 'That day is fully booked. Please pick another day.';
        else try {
            $s = $conn->prepare("INSERT INTO appointments (user_id, reason_id, appointment_date, queue_number) VALUES (?, ?, ?, ?)");
            $s->bind_param('iisi', $u['id'], $rid, $date, $next);
            $s->execute();
            flash("Visit booked. Your queue number is $next.");
            redirect('appointments.php');
        } catch (mysqli_sql_exception $ex) { $err = 'You already have a visit on that day.'; }
    }
}
$sql = "SELECT a.appointment_id, a.appointment_date, a.queue_number, a.status, r.reason_name, u.full_name FROM appointments a
        JOIN visit_reasons r ON r.reason_id = a.reason_id JOIN users u ON u.user_id = a.user_id ";
$list = $u['role'] === 'admin'
    ? rows($conn, $sql . "WHERE a.appointment_date >= CURDATE() ORDER BY a.appointment_date, a.queue_number")
    : rows($conn, $sql . "WHERE a.user_id = ? ORDER BY a.appointment_date DESC", 'i', [$u['id']]);
page_start('Appointments'); ?>
<section class="wrap"><h2>Appointments</h2><div class="split">
<?php if ($u['role'] === 'student'): ?>
<form class="card" method="post"><h3>Book a visit</h3>
<label for="appointment_date">Date</label><input type="date" id="appointment_date" name="appointment_date" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['appointment_date'] ?? '') ?>">
<label for="reason_id">Reason for visit</label><select id="reason_id" name="reason_id"><option value="">Choose...</option>
<?php foreach ($reasons as $r): ?><option value="<?= $r['reason_id'] ?>"><?= e($r['reason_name']) ?></option><?php endforeach; ?></select>
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Book this day</button></form>
<?php endif; ?>
<div class="card"><h3><?= $u['role'] === 'admin' ? 'Upcoming bookings' : 'My appointments' ?></h3>
<?php if ($list): ?><table><tr><th>Date</th><?= $u['role'] === 'admin' ? '<th>Student</th>' : '' ?><th>Reason</th><th>Queue</th><th>Status</th><th></th></tr>
<?php foreach ($list as $a): $st = ($a['status'] === 'Upcoming' && $a['appointment_date'] < date('Y-m-d')) ? 'Completed' : $a['status']; ?>
<tr><td><?= date('M j, Y', strtotime($a['appointment_date'])) ?></td><?= $u['role'] === 'admin' ? '<td>' . e($a['full_name']) . '</td>' : '' ?><td><?= e($a['reason_name']) ?></td><td><?= $a['queue_number'] ?></td><td><?= $st ?></td><td><?php if ($u['role'] === 'admin' || $a['appointment_date'] >= date('Y-m-d')): ?><form method="post" onsubmit="return confirm('<?= $u['role'] === 'admin' ? 'Delete' : 'Cancel' ?> this appointment?')"><input type="hidden" name="delete" value="<?= $a['appointment_id'] ?>"><button class="btn ghost" type="submit"><?= $u['role'] === 'admin' ? 'Delete' : 'Cancel' ?></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></table><?php else: ?><p>No appointments yet.</p><?php endif; ?></div></div></section>
<?php page_end();
