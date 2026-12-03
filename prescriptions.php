<?php
// FEATURE 2 - Prescriptions: clinic staff INSERT a prescription, students SELECT their own
require 'includes/auth.php'; require 'includes/layout.php';
require_login();
$u = user(); $admin = $u['role'] === 'admin'; $err = '';
$pickups = ['Will pick up' => 'Yes, I will pick it up', 'Someone else will pick up' => 'Someone else will pick it up for me', 'Will not pick up' => 'No, I will not pick it up'];
$students = $admin ? rows($conn, "SELECT user_id, full_name, school_id FROM users WHERE role = 'student' ORDER BY full_name") : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$admin) {
    $choice = $_POST['pickup'] ?? ''; $rxid = (int)($_POST['pickup_id'] ?? 0);
    if (isset($pickups[$choice])) {
        $s = $conn->prepare("UPDATE prescriptions SET pickup_status = ? WHERE prescription_id = ? AND patient_id = ?");
        $s->bind_param('sii', $choice, $rxid, $u['id']); $s->execute();
        flash('Your pickup choice was saved.');
    }
    redirect('prescriptions.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin) {
    $pid = (int)($_POST['patient_id'] ?? 0); $med = trim(preg_replace('/\s+/', ' ', $_POST['medicine'] ?? '')); $how = trim($_POST['instructions'] ?? ''); $date = $_POST['date_prescribed'] ?? '';
    if (!in_array($pid, array_column($students, 'user_id'))) $err = 'Choose a student.';
    elseif ($med === '' || mb_strlen($med) > 100) $err = 'Enter the medicine (up to 100 characters).';
    elseif ($how === '' || mb_strlen($how) > 255) $err = 'Enter the instructions (up to 255 characters).';
    elseif (!valid_date($date)) $err = 'Pick a valid date.';
    else {
        $s = $conn->prepare("INSERT INTO medicines (generic_name) VALUES (?) ON DUPLICATE KEY UPDATE medicine_id = LAST_INSERT_ID(medicine_id)");
        $s->bind_param('s', $med); $s->execute();
        $mid = $conn->insert_id;
        $s = $conn->prepare("INSERT INTO prescriptions (patient_id, prescribed_by, medicine_id, instructions, date_prescribed) VALUES (?, ?, ?, ?, ?)");
        $s->bind_param('iiiss', $pid, $u['id'], $mid, $how, $date);
        $s->execute();
        flash('Prescription saved.');
        redirect('prescriptions.php');
    }
}
$sql = "SELECT p.prescription_id, p.date_prescribed, p.instructions, p.pickup_status, m.generic_name AS medicine, s.full_name AS patient, d.full_name AS prescriber FROM prescriptions p
        JOIN medicines m ON m.medicine_id = p.medicine_id JOIN users s ON s.user_id = p.patient_id JOIN users d ON d.user_id = p.prescribed_by ";
$list = $admin ? rows($conn, $sql . "ORDER BY p.date_prescribed DESC, p.prescription_id DESC")
               : rows($conn, $sql . "WHERE p.patient_id = ? ORDER BY p.date_prescribed DESC, p.prescription_id DESC", 'i', [$u['id']]);
page_start('Prescriptions'); ?>
<section class="wrap"><h2>Prescriptions</h2><div<?= $admin ? ' class="split side"' : '' ?>>
<?php if ($admin): ?>
<form class="card" method="post"><h3>Add a prescription</h3>
<label for="patient_id">Student</label><select id="patient_id" name="patient_id"><option value="">Choose...</option>
<?php foreach ($students as $s): ?><option value="<?= $s['user_id'] ?>"<?= (int)($_POST['patient_id'] ?? 0) === (int)$s['user_id'] ? ' selected' : '' ?>><?= e($s['full_name'] . ' (' . $s['school_id'] . ')') ?></option><?php endforeach; ?></select>
<label for="medicine">Medicine (generic name)</label><div class="suggestWrap"><input id="medicine" name="medicine" placeholder="e.g. Paracetamol" autocomplete="off" value="<?= e($_POST['medicine'] ?? '') ?>"><div class="suggest" id="suggest" hidden></div></div>
<p class="hint" id="medHint"></p>
<label for="instructions">Instructions</label><input id="instructions" name="instructions" placeholder="e.g. 500 mg, 1 tablet every 6 hours" value="<?= e($_POST['instructions'] ?? '') ?>">
<label for="date_prescribed">Date</label><input type="date" id="date_prescribed" name="date_prescribed" value="<?= e($_POST['date_prescribed'] ?? date('Y-m-d')) ?>">
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Save prescription</button></form>
<?php endif; ?>
<div class="card"><h3><?= $admin ? 'Prescription history' : 'My prescriptions' ?></h3>
<?php if ($admin): ?>
<?php if ($list): ?><table><tr><th>Date</th><th>Student</th><th>Medicine</th><th>Instructions</th><th>Pickup</th><th>By</th></tr>
<?php foreach ($list as $p): ?><tr><td><?= date('M j, Y', strtotime($p['date_prescribed'])) ?></td><td><?= e($p['patient']) ?></td><td><?= e($p['medicine']) ?></td><td><?= e($p['instructions']) ?></td><td><?= e($p['pickup_status']) ?></td><td><?= e($p['prescriber']) ?></td></tr>
<?php endforeach; ?></table><?php else: ?><p>No prescriptions yet.</p><?php endif; ?>
<?php else: foreach ($list as $p): ?><div class="rx"><h3><?= e($p['medicine']) ?></h3><p><?= e($p['instructions']) ?></p>
<small><?= date('M j, Y', strtotime($p['date_prescribed'])) ?>. Prescribed by <?= e($p['prescriber']) ?></small>
<p class="hint">Pickup: <?= e($p['pickup_status']) ?></p>
<button class="btn" type="button" data-pickup data-id="<?= $p['prescription_id'] ?>" data-med="<?= e($p['medicine']) ?>" data-current="<?= e($p['pickup_status']) ?>">Confirm pickup</button></div>
<?php endforeach; if (!$list) echo '<p>No prescriptions yet.</p>'; endif; ?></div></div></section>
<?php if ($admin): ?>
<script>
const medInput = document.getElementById('medicine'), medBox = document.getElementById('suggest'), medHint = document.getElementById('medHint');
let medTimer;
medInput.addEventListener('input', () => {
  clearTimeout(medTimer);
  const q = medInput.value.trim();
  if (!q) { medBox.hidden = true; medHint.textContent = ''; return; }
  medTimer = setTimeout(() => {
    fetch('medicines_search.php?q=' + encodeURIComponent(q)).then(r => r.json()).then(list => {
      medBox.innerHTML = '';
      list.forEach(name => {
        const b = document.createElement('button');
        b.type = 'button'; b.textContent = name;
        b.onclick = () => { medInput.value = name; medBox.hidden = true; medHint.textContent = 'Found in the medicine list.'; };
        medBox.appendChild(b);
      });
      medBox.hidden = !list.length;
      medHint.textContent = list.some(n => n.toLowerCase() === q.toLowerCase()) ? 'Found in the medicine list.' : 'Not in the list yet. It will be added when you save.';
    });
  }, 200);
});
document.addEventListener('click', e => { if (e.target !== medInput && !medBox.contains(e.target)) medBox.hidden = true; });
</script>
<?php else: ?>
<dialog id="pickupDialog" class="modal"><form method="post"><h3>Confirm pickup</h3><p id="pickupMed"></p>
<input type="hidden" name="pickup_id" id="pickupId">
<label for="pickup">Will you be picking this up from the clinic?</label><select id="pickup" name="pickup">
<?php foreach ($pickups as $value => $text): ?><option value="<?= e($value) ?>"><?= e($text) ?></option><?php endforeach; ?></select>
<div class="modalActions"><button type="button" class="btn alt" id="pickupNo">Cancel</button><button class="btn" type="submit">Confirm</button></div></form></dialog>
<script>
const pickupDialog = document.getElementById('pickupDialog'), pickupSelect = document.getElementById('pickup');
document.querySelectorAll('[data-pickup]').forEach(b => b.onclick = () => {
  document.getElementById('pickupId').value = b.dataset.id;
  document.getElementById('pickupMed').textContent = b.dataset.med;
  pickupSelect.selectedIndex = 0;
  if ([...pickupSelect.options].some(o => o.value === b.dataset.current)) pickupSelect.value = b.dataset.current;
  pickupDialog.showModal();
});
document.getElementById('pickupNo').onclick = () => pickupDialog.close();
</script>
<?php endif; ?>
<?php page_end();
