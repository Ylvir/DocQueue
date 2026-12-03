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
    $queue = rows($conn, "SELECT a.queue_number, a.appointment_time, u.full_name, u.school_id, r.reason_name FROM appointments a
        JOIN users u ON u.user_id = a.user_id JOIN visit_reasons r ON r.reason_id = a.reason_id
        WHERE a.appointment_date = CURDATE() ORDER BY a.queue_number");
    $byReason = rows($conn, "SELECT r.reason_name, COUNT(a.appointment_id) AS total FROM visit_reasons r
        LEFT JOIN appointments a ON a.reason_id = r.reason_id GROUP BY r.reason_id, r.reason_name ORDER BY total DESC, r.reason_name");
    $visits = rows($conn, "SELECT a.appointment_date, a.appointment_time, u.full_name, r.reason_name FROM appointments a
        JOIN users u ON u.user_id = a.user_id JOIN visit_reasons r ON r.reason_id = a.reason_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 10");
    $byMed = rows($conn, "SELECT m.generic_name, COUNT(p.prescription_id) AS total FROM prescriptions p
        JOIN medicines m ON m.medicine_id = p.medicine_id GROUP BY m.medicine_id, m.generic_name ORDER BY total DESC, m.generic_name LIMIT 8");
    $given = rows($conn, "SELECT p.date_prescribed, m.generic_name, u.full_name FROM prescriptions p
        JOIN medicines m ON m.medicine_id = p.medicine_id JOIN users u ON u.user_id = p.patient_id
        ORDER BY p.date_prescribed DESC, p.prescription_id DESC LIMIT 10");
    $maxReason = max(array_merge([1], array_map('intval', array_column($byReason, 'total'))));
    $maxMed = max(array_merge([1], array_map('intval', array_column($byMed, 'total'))));
    $stats = [[$today . '/10', 'Booked today', 'appointments.php'], [$students, 'Student accounts', 'appointments.php'], [$pending, 'Pending certificates', 'certificates.php'], [$rx, 'Prescriptions given', 'prescriptions.php']];
} else {
    $up = count_of($conn, "SELECT COUNT(*) FROM appointments WHERE user_id = ? AND appointment_date >= CURDATE() AND status <> 'Cancelled'", 'i', [$id]);
    $rx = count_of($conn, "SELECT COUNT(*) FROM prescriptions WHERE patient_id = ?", 'i', [$id]);
    $pending = count_of($conn, "SELECT COUNT(*) FROM certificate_requests WHERE user_id = ? AND status = 'Pending'", 'i', [$id]);
    $next = rows($conn, "SELECT a.appointment_date, a.appointment_time, a.queue_number, r.reason_name FROM appointments a JOIN visit_reasons r ON r.reason_id = a.reason_id
        WHERE a.user_id = ? AND a.appointment_date >= CURDATE() AND a.status <> 'Cancelled' ORDER BY a.appointment_date, a.appointment_time LIMIT 1", 'i', [$id]);
    $stats = [[$up, 'Upcoming visits', 'appointments.php'], [$rx, 'Prescriptions', 'prescriptions.php'], [$pending, 'Pending certificates', 'certificates.php']];
} ?>
<section class="wrap"><h2>Hello, <?= e(explode(' ', $u['name'])[0]) ?></h2><div class="cols">
<?php foreach ($stats as $s): ?><a class="stat" href="<?= $s[2] ?>"><b><?= e($s[0]) ?></b><?= e($s[1]) ?></a><?php endforeach; ?></div>
<?php if ($admin): ?>
<div class="card"><h3>Today's queue</h3>
<?php if ($queue): ?><table><tr><th>Queue</th><th>Time</th><th>Name</th><th>Student ID</th><th>Reason</th></tr>
<?php foreach ($queue as $q): ?><tr><td><?= $q['queue_number'] ?></td><td><?= show_time($q['appointment_time']) ?></td><td><?= e($q['full_name']) ?></td><td><?= e($q['school_id']) ?></td><td><?= e($q['reason_name']) ?></td></tr><?php endforeach; ?></table>
<?php else: ?><p>Nobody is booked today.</p><?php endif; ?></div>
<div class="split even">
<div class="card"><h3>Visits by reason</h3>
<?php if ($byReason): ?><table><tr><th>Reason</th><th>Visits</th><th>Graph</th></tr>
<?php foreach ($byReason as $r): ?><tr><td><?= e($r['reason_name']) ?></td><td><?= $r['total'] ?></td><td class="graph"><div class="bar"><div style="width:<?= round($r['total'] / $maxReason * 100) ?>%"></div></div></td></tr><?php endforeach; ?></table>
<?php else: ?><p>No visit reasons yet.</p><?php endif; ?></div>
<div class="card"><h3>Dispensed medicine</h3>
<?php if ($byMed): ?><table><tr><th>Medicine</th><th>Given</th><th>Graph</th></tr>
<?php foreach ($byMed as $m): ?><tr><td><?= e($m['generic_name']) ?></td><td><?= $m['total'] ?></td><td class="graph"><div class="bar"><div style="width:<?= round($m['total'] / $maxMed * 100) ?>%"></div></div></td></tr><?php endforeach; ?></table>
<?php else: ?><p>No medicine has been given yet.</p><?php endif; ?></div>
<div class="card"><h3>Visit list</h3>
<?php if ($visits): ?><table><tr><th>Date</th><th>Time</th><th>Student</th><th>Reason</th></tr>
<?php foreach ($visits as $v): ?><tr><td><?= date('M j, Y', strtotime($v['appointment_date'])) ?></td><td><?= show_time($v['appointment_time']) ?></td><td><?= e($v['full_name']) ?></td><td><?= e($v['reason_name']) ?></td></tr><?php endforeach; ?></table>
<?php else: ?><p>No visits yet.</p><?php endif; ?></div>
<div class="card"><h3>Medicine given to patients</h3>
<?php if ($given): ?><table><tr><th>Date</th><th>Patient</th><th>Medicine</th></tr>
<?php foreach ($given as $g): ?><tr><td><?= date('M j, Y', strtotime($g['date_prescribed'])) ?></td><td><?= e($g['full_name']) ?></td><td><?= e($g['generic_name']) ?></td></tr><?php endforeach; ?></table>
<?php else: ?><p>No prescriptions yet.</p><?php endif; ?></div>
</div>
<?php else: ?>
<div class="card"><h3>Your next visit</h3>
<?php if ($next): ?><p class="big"><?= date('l, F j, Y', strtotime($next[0]['appointment_date'])) ?></p><p><?= e($next[0]['reason_name']) ?>. <?= show_time($next[0]['appointment_time']) ?>. Queue number <?= $next[0]['queue_number'] ?> of 10.</p>
<?php else: ?><p>You have no visit booked.</p><a class="btn" href="appointments.php">Book a visit</a><?php endif; ?></div>
<?php endif; ?></section>
<?php page_end();
