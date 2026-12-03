<?php
// FEATURE 2 - Prescriptions: clinic staff INSERT a prescription, students SELECT their own
require 'includes/auth.php'; require 'includes/layout.php';
require_login();
$u = user(); $admin = $u['role'] === 'admin'; $err = '';
$students = $admin ? rows($conn, "SELECT user_id, full_name, school_id FROM users WHERE role = 'student' ORDER BY full_name") : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin) {
    $pid = (int)($_POST['patient_id'] ?? 0); $med = trim($_POST['medicine'] ?? ''); $how = trim($_POST['instructions'] ?? ''); $date = $_POST['date_prescribed'] ?? '';
    if (!in_array($pid, array_column($students, 'user_id'))) $err = 'Choose a student.';
    elseif ($med === '' || mb_strlen($med) > 100) $err = 'Enter the medicine (up to 100 characters).';
    elseif ($how === '' || mb_strlen($how) > 255) $err = 'Enter the instructions (up to 255 characters).';
    elseif (!valid_date($date)) $err = 'Pick a valid date.';
    else {
        $s = $conn->prepare("INSERT INTO prescriptions (patient_id, prescribed_by, medicine, instructions, date_prescribed) VALUES (?, ?, ?, ?, ?)");
        $s->bind_param('iisss', $pid, $u['id'], $med, $how, $date);
        $s->execute();
        flash('Prescription saved.');
        redirect('prescriptions.php');
    }
}
$sql = "SELECT p.date_prescribed, p.medicine, p.instructions, s.full_name AS patient, d.full_name AS prescriber FROM prescriptions p
        JOIN users s ON s.user_id = p.patient_id JOIN users d ON d.user_id = p.prescribed_by ";
$list = $admin ? rows($conn, $sql . "ORDER BY p.date_prescribed DESC, p.prescription_id DESC")
               : rows($conn, $sql . "WHERE p.patient_id = ? ORDER BY p.date_prescribed DESC, p.prescription_id DESC", 'i', [$u['id']]);
page_start('Prescriptions'); ?>
<section class="wrap"><h2>Prescriptions</h2><div class="split">
<?php if ($admin): ?>
<form class="card" method="post"><h3>Add a prescription</h3>
<label for="patient_id">Student</label><select id="patient_id" name="patient_id"><option value="">Choose...</option>
<?php foreach ($students as $s): ?><option value="<?= $s['user_id'] ?>"><?= e($s['full_name'] . ' (' . $s['school_id'] . ')') ?></option><?php endforeach; ?></select>
<label for="medicine">Medicine</label><input id="medicine" name="medicine" placeholder="e.g. Paracetamol 500 mg" value="<?= e($_POST['medicine'] ?? '') ?>">
<label for="instructions">Instructions</label><input id="instructions" name="instructions" placeholder="e.g. 1 tablet every 6 hours" value="<?= e($_POST['instructions'] ?? '') ?>">
<label for="date_prescribed">Date</label><input type="date" id="date_prescribed" name="date_prescribed" value="<?= e($_POST['date_prescribed'] ?? date('Y-m-d')) ?>">
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Save prescription</button></form>
<?php endif; ?>
<div class="card"><h3><?= $admin ? 'All prescriptions' : 'My prescriptions' ?></h3>
<?php foreach ($list as $p): ?><div class="rx"><h3><?= e($p['medicine']) ?></h3><p><?= e($p['instructions']) ?></p>
<small><?= date('M j, Y', strtotime($p['date_prescribed'])) ?>. <?= $admin ? 'For ' . e($p['patient']) . '. ' : '' ?>Prescribed by <?= e($p['prescriber']) ?></small></div>
<?php endforeach; if (!$list) echo '<p>No prescriptions yet.</p>'; ?></div></div></section>
<?php page_end();
