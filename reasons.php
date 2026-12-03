<?php
// FEATURE 4 - Visit reasons (clinic staff only): INSERT a new reason, SELECT the list with how often each is used
require 'includes/auth.php'; require 'includes/layout.php';
require_login('admin');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['reason_name'] ?? '');
    if ($name === '' || mb_strlen($name) > 50) $err = 'Enter a reason (up to 50 characters).';
    else try {
        $s = $conn->prepare("INSERT INTO visit_reasons (reason_name) VALUES (?)");
        $s->bind_param('s', $name); $s->execute();
        flash('Visit reason added.'); redirect('reasons.php');
    } catch (mysqli_sql_exception $ex) { $err = 'That reason already exists.'; }
}
$list = rows($conn, "SELECT r.reason_id, r.reason_name, COUNT(a.appointment_id) AS total FROM visit_reasons r
    LEFT JOIN appointments a ON a.reason_id = r.reason_id GROUP BY r.reason_id, r.reason_name ORDER BY r.reason_id");
page_start('Visit reasons'); ?>
<section class="wrap"><h2>Visit reasons</h2><div class="split">
<form class="card" method="post"><h3>Add a reason</h3><p>Students pick from these reasons when they book a visit.</p>
<label for="reason_name">Reason</label><input id="reason_name" name="reason_name" placeholder="e.g. Vaccination" value="<?= e($_POST['reason_name'] ?? '') ?>">
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Add reason</button></form>
<div class="card"><h3>Current reasons</h3><table><tr><th>#</th><th>Reason</th><th>Bookings</th></tr>
<?php foreach ($list as $r): ?><tr><td><?= $r['reason_id'] ?></td><td><?= e($r['reason_name']) ?></td><td><?= $r['total'] ?></td></tr><?php endforeach; ?></table></div></div></section>
<?php page_end();
