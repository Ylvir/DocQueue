<?php
require 'includes/auth.php'; require 'includes/layout.php';
if (user()) redirect('dashboard.php');
$err = '';
$courses = rows($conn, "SELECT course_id, course_name FROM courses ORDER BY course_name");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? ''); $sid = strtoupper(trim($_POST['school_id'] ?? ''));
    $email = trim($_POST['email'] ?? ''); $course = (int)($_POST['course_id'] ?? 0);
    $pw = $_POST['password'] ?? '';
    if ($name === '' || mb_strlen($name) > 100) $err = 'Enter your full name (up to 100 characters).';
    elseif (!preg_match('/^\d{4}-\d{4,5}$/', $sid)) $err = 'Student ID should look like 2024-00123.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid email.';
    elseif (!in_array($course, array_column($courses, 'course_id'))) $err = 'Choose your course.';
    elseif (strlen($pw) < 6) $err = 'Password needs at least 6 characters.';
    elseif ($pw !== ($_POST['confirm'] ?? '')) $err = 'Passwords do not match.';
    elseif (count_of($conn, "SELECT COUNT(*) FROM users WHERE school_id = ?", 's', [$sid]) > 0) $err = 'That student ID already has an account.';
    else {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $s = $conn->prepare("INSERT INTO users (school_id, full_name, email, password_hash, role, course_id) VALUES (?, ?, ?, ?, 'student', ?)");
        $s->bind_param('ssssi', $sid, $name, $email, $hash, $course);
        $s->execute();
        flash('Account created. You can log in now.');
        redirect('login.php');
    }
}
page_start('Register'); ?>
<section class="wrap"><h2>Create an account</h2>
<form class="card" style="max-width:480px;margin:0 auto" method="post">
<label for="full_name">Full name</label><input id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>">
<label for="school_id">Student ID</label><input id="school_id" name="school_id" placeholder="e.g. 2024-00123" value="<?= e($_POST['school_id'] ?? '') ?>">
<label for="course_id">Course</label><select id="course_id" name="course_id"><option value="">Choose...</option>
<?php foreach ($courses as $c): ?><option value="<?= $c['course_id'] ?>"<?= (int)($_POST['course_id'] ?? 0) === (int)$c['course_id'] ? ' selected' : '' ?>><?= e($c['course_name']) ?></option><?php endforeach; ?></select>
<label for="email">Email</label><input id="email" name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>">
<label for="password">Password</label><input id="password" name="password" type="password">
<label for="confirm">Confirm password</label><input id="confirm" name="confirm" type="password">
<p class="error"><?= e($err) ?></p><button class="btn" type="submit">Register</button>
<p class="hint">Already registered? <a href="login.php">Log in</a>.</p></form></section>
<?php page_end();
