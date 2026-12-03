<?php
require 'includes/auth.php'; require 'includes/layout.php';
require_login();
$u = user(); $id = $u['id']; $admin = $u['role'] === 'admin';
page_start('Dashboard');
if ($admin) {
    $today = count_of($conn, "SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()");
    $students = count_of($conn, "SELECT COUNT(*) FROM users WHERE role = 'student'");
    $pending = count_of($conn, "SELECT COUNT(*) FROM certificate_requests WHERE status = 'Pending'");
    $rx = count_of($conn, "SELECT COUNT(*) FROM prescriptions");
    $queue = rows($conn, "SELECT a.queue_number, u.full_name, u.school_id, r.reason_name FROM appointments a
        JOIN users u ON u.user_id = a.user_id JOIN visit_reasons r ON r.reason_id = a.reason_id
        WHERE a.appointment_date = CURDATE() ORDER BY a.queue_number");
    $stats = [[$today . '/10', 'Booked today', 'appointments.php'], [$students, 'Student accounts', 'appointments.php'], [$pending, 'Pending certificates', 'certificates.php'], [$rx, 'Prescriptions given', 'prescriptions.php']];
} else {
    $up = count_of($conn, "SELECT COUNT(*) FROM appointments WHERE user_id = ? AND appointment_date >= CURDATE() AND status <> 'Cancelled'", 'i', [$id]);
    $rx = count_of($conn, "SELECT COUNT(*) FROM prescriptions WHERE patient_id = ?", 'i', [$id]);
    $pending = count_of($conn, "SELECT COUNT(*) FROM certificate_requests WHERE user_id = ? AND status = 'Pending'", 'i', [$id]);
    $next = rows($conn, "SELECT a.appointment_date, a.queue_number, r.reason_name FROM appointments a JOIN visit_reasons r ON r.reason_id = a.reason_id
        WHERE a.user_id = ? AND a.appointment_date >= CURDATE() AND a.status <> 'Cancelled' ORDER BY a.appointment_date LIMIT 1", 'i', [$id]);
    $stats = [[$up, 'Upcoming visits', 'appointments.php'], [$rx, 'Prescriptions', 'prescriptions.php'], [$pending, 'Pending certificates', 'certificates.php']];
} ?>
<section class="wrap"><h2>Hello, <?= e(explode(' ', $u['name'])[0]) ?></h2><div class="cols">
<?php foreach ($stats as $s): ?><a class="stat" href="<?= $s[2] ?>"><b><?= e($s[0]) ?></b><?= e($s[1]) ?></a><?php endforeach; ?></div>
<?php if ($admin): ?>
<div class="card"><h3>Today's queue</h3>
<?php if ($queue): ?><table><tr><th>Queue</th><th>Name</th><th>Student ID</th><th>Reason</th></tr>
<?php foreach ($queue as $q): ?><tr><td><?= $q['queue_number'] ?></td><td><?= e($q['full_name']) ?></td><td><?= e($q['school_id']) ?></td><td><?= e($q['reason_name']) ?></td></tr><?php endforeach; ?></table>
<?php else: ?><p>Nobody is booked today.</p><?php endif; ?></div>
<?php else: ?>
<div class="card"><h3>Your next visit</h3>
<?php if ($next): ?><p class="big"><?= date('l, F j, Y', strtotime($next[0]['appointment_date'])) ?></p><p><?= e($next[0]['reason_name']) ?>. Queue number <?= $next[0]['queue_number'] ?> of 10.</p>
<?php else: ?><p>You have no visit booked.</p><a class="btn" href="appointments.php">Book a visit</a><?php endif; ?></div>
<?php endif; ?></section>
<?php page_end();
