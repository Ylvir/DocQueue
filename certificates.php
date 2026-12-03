<?php
// FEATURE 3 - Medical certificate requests: students INSERT a request, staff mark it ready, both SELECT the list
require 'includes/auth.php'; require 'includes/layout.php';
require_login();
$u = user(); $admin = $u['role'] === 'admin'; $err = '';
$purposes = rows($conn, "SELECT purpose_id, purpose_name FROM certificate_purposes ORDER BY purpose_id");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($admin && isset($_POST['delete'])) {
        $s = $conn->prepare("DELETE FROM certificate_requests WHERE request_id = ? AND status <> 'Picked up'");
        $s->bind_param('i', $_POST['delete']); $s->execute();
        flash('Request deleted.'); redirect('certificates.php');
    }
    if (!$admin && isset($_POST['delete'])) {   // a student can cancel only their own pending request
        $s = $conn->prepare("DELETE FROM certificate_requests WHERE request_id = ? AND user_id = ? AND status = 'Pending'");
        $s->bind_param('ii', $_POST['delete'], $u['id']); $s->execute();
        flash('Your request was cancelled.'); redirect('certificates.php');
    }
    if ($admin && isset($_POST['ready'])) {
        $s = $conn->prepare("UPDATE certificate_requests SET status = 'Ready for pickup' WHERE request_id = ?");
        $s->bind_param('i', $_POST['ready']); $s->execute();
        flash('Marked as ready for pickup.'); redirect('certificates.php');
    }
    if ($admin && isset($_POST['done'])) {
        $s = $conn->prepare("UPDATE certificate_requests SET status = 'Picked up' WHERE request_id = ? AND status = 'Ready for pickup'");
        $s->bind_param('i', $_POST['done']); $s->execute();
        flash('Marked as picked up.'); redirect('certificates.php');
    }
    if (!$admin) {
        $pid = (int)($_POST['purpose_id'] ?? 0); $date = $_POST['pickup_date'] ?? '';
        if (!in_array($pid, array_column($purposes, 'purpose_id'))) $err = 'Choose a purpose.';
        elseif (!valid_date($date) || $date < date('Y-m-d') || !is_weekday($date)) $err = 'Pick a weekday from today onward.';
        else {
            $s = $conn->prepare("INSERT INTO certificate_requests (user_id, purpose_id, pickup_date) VALUES (?, ?, ?)");
            $s->bind_param('iis', $u['id'], $pid, $date); $s->execute();
            flash('Request sent to the clinic.'); redirect('certificates.php');
        }
    }
}
$sql = "SELECT c.request_id, c.pickup_date, c.status, pu.purpose_name, u.full_name FROM certificate_requests c
        JOIN certificate_purposes pu ON pu.purpose_id = c.purpose_id JOIN users u ON u.user_id = c.user_id ";
$list = $admin ? rows($conn, $sql . "ORDER BY c.request_id DESC") : rows($conn, $sql . "WHERE c.user_id = ? ORDER BY c.request_id DESC", 'i', [$u['id']]);
page_start('Certificates'); ?>
<section class="wrap"><h2>Medical certificates</h2><div class="split">
<?php if (!$admin): ?>
<form class="card" method="post"><h3>New request</h3>
<label for="purpose_id">Purpose</label><select id="purpose_id" name="purpose_id"><option value="">Choose...</option>
<?php foreach ($purposes as $p): ?><option value="<?= $p['purpose_id'] ?>"><?= e($p['purpose_name']) ?></option><?php endforeach; ?></select>
<label for="pickup_date">Preferred pickup date</label><input type="date" id="pickup_date" name="pickup_date" min="<?= date('Y-m-d') ?>">
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Send request</button></form>
<?php endif; ?>
<div class="card"><h3><?= $admin ? 'All requests' : 'My requests' ?></h3>
<?php if ($list): ?><table><tr><?= $admin ? '<th>Student</th>' : '' ?><th>Purpose</th><th>Pickup date</th><th>Status</th><th></th></tr>
<?php foreach ($list as $c): ?><tr><?= $admin ? '<td>' . e($c['full_name']) . '</td>' : '' ?><td><?= e($c['purpose_name']) ?></td><td><?= date('M j, Y', strtotime($c['pickup_date'])) ?></td><td><?= e(!$admin && $c['status'] === 'Picked up' ? 'Completed' : $c['status']) ?></td>
<?php if ($admin): ?><td><?php if ($c['status'] === 'Picked up'): ?><button class="btn" type="button" disabled>Completed</button><?php else: ?><?php if ($c['status'] === 'Pending'): ?><form method="post"><input type="hidden" name="ready" value="<?= $c['request_id'] ?>"><button class="btn" type="submit">Mark ready</button></form><?php elseif ($c['status'] === 'Ready for pickup'): ?><form method="post" onsubmit="return confirm('Confirm that this certificate was picked up?')"><input type="hidden" name="done" value="<?= $c['request_id'] ?>"><button class="btn" type="submit">Done</button></form><?php endif; ?><form method="post" onsubmit="return confirm('Delete this request?')"><input type="hidden" name="delete" value="<?= $c['request_id'] ?>"><button class="btn ghost" type="submit">Delete</button></form><?php endif; ?></td><?php else: ?><td><?php if ($c['status'] === 'Pending'): ?><form method="post" onsubmit="return confirm('Cancel this request?')"><input type="hidden" name="delete" value="<?= $c['request_id'] ?>"><button class="btn ghost" type="submit">Cancel</button></form><?php endif; ?></td><?php endif; ?></tr>
<?php endforeach; ?></table><?php else: ?><p>No requests yet.</p><?php endif; ?></div></div></section>
<?php page_end();