<?php
require 'includes/auth.php'; require 'includes/layout.php';
if (user()) redirect('dashboard.php');
$err = '';
if (isset($_GET['out'])) flash('You have been logged out.');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid = strtoupper(trim($_POST['school_id'] ?? ''));
    $found = rows($conn, "SELECT user_id, full_name, role, password_hash FROM users WHERE school_id = ?", 's', [$sid]);
    if ($found && check_password($_POST['password'] ?? '', $found[0]['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$found[0]['user_id'], 'name' => $found[0]['full_name'], 'role' => $found[0]['role']];
        flash('Welcome, ' . explode(' ', $found[0]['full_name'])[0] . '.');
        redirect('dashboard.php');
    }
    $err = 'Wrong ID or password.';
}
page_start('Log in'); ?>
<section class="login"><div class="loginLeft"><h1>DocQueue</h1><p>Log in to book a visit to the university clinic and see which days still have room.</p></div>
<form class="card loginBox" method="post"><h2>Log in</h2>
<label for="school_id">Student or staff ID</label><input id="school_id" name="school_id" placeholder="e.g. 2021-00001" autocomplete="off" value="<?= e($_POST['school_id'] ?? '') ?>">
<label for="password">Password</label><input id="password" name="password" type="password">
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Log in</button>
<p class="hint">Demo logins: 2021-00001 / student123 or ADMIN-001 / admin123</p>
<p class="hint">No account yet? <a href="register.php">Register here</a>.</p></form></section>
<?php page_end();
