<?php
// FEATURE 4 - Visit reasons (clinic staff only): INSERT a new reason, SELECT the list with how often each is used
require 'includes/auth.php'; require 'includes/layout.php';
require_login('admin');
$err = ''; $providers = ['Doctor', 'Dentist'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['reason_name'] ?? ''); $prov = $_POST['provider'] ?? '';
    if ($name === '' || mb_strlen($name) > 50) $err = 'Enter a reason (up to 50 characters).';
    elseif (!in_array($prov, $providers, true)) $err = 'Choose who sees this visit.';
    else try {
        $s = $conn->prepare("INSERT INTO visit_reasons (reason_name, provider) VALUES (?, ?)");
        $s->bind_param('ss', $name, $prov); $s->execute();
        flash('Visit reason added.'); redirect('reasons.php');
    } catch (mysqli_sql_exception $ex) { $err = 'That reason already exists.'; }
}
$list = rows($conn, "SELECT r.reason_id, r.reason_name, r.provider, COUNT(a.appointment_id) AS total FROM visit_reasons r
    LEFT JOIN appointments a ON a.reason_id = r.reason_id GROUP BY r.reason_id, r.reason_name, r.provider ORDER BY r.reason_id");
page_start('Visit reasons'); ?>
<section class="wrap"><h2>Visit reasons</h2><div class="split">
<form class="card" method="post"><h3>Add a reason</h3><p>Students pick from these reasons when they book a visit.</p>
<label for="reason_name">Reason</label><input id="reason_name" name="reason_name" placeholder="e.g. Vaccination" value="<?= e($_POST['reason_name'] ?? '') ?>">
<label for="provider">Seen by</label><select id="provider" name="provider"><option value="">Choose...</option>
<?php foreach ($providers as $p): ?><option value="<?= $p ?>"<?= ($_POST['provider'] ?? '') === $p ? ' selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select>
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Add reason</button></form>
<div class="card"><h3>Current reasons</h3><table><tr><th>#</th><th>Reason</th><th>Seen by</th><th>Bookings</th></tr>
<?php foreach ($list as $r): ?><tr><td><?= $r['reason_id'] ?></td><td><?= e($r['reason_name']) ?></td><td><?= e($r['provider']) ?></td><td><?= $r['total'] ?></td></tr><?php endforeach; ?></table></div></div></section>
<?php page_end();
