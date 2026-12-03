<?php
// Session, database, and small helper functions used by every page
session_start();
require_once __DIR__ . '/../config/db.php';

function e($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
function user() { return $_SESSION['user'] ?? null; }
function redirect($url) { header("Location: $url"); exit; }
function flash($msg, $type = 'open') { $_SESSION['flash'] = [$msg, $type]; }

// Protected pages call this: not logged in -> login page; wrong role -> dashboard
function require_login($role = null) {
    if (!user()) { flash('Please log in first.', 'full'); redirect('login.php'); }
    if ($role && user()['role'] !== $role) redirect('dashboard.php');
}

// Run a SELECT with prepared-statement values and return all rows
function rows($conn, $sql, $types = '', $args = []) {
    $s = $conn->prepare($sql);
    if ($types) $s->bind_param($types, ...$args);
    $s->execute();
    return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}
function count_of($conn, $sql, $types = '', $args = []) {
    return (int) array_values(rows($conn, $sql, $types, $args)[0])[0];
}
// Seeded demo accounts use SHA-256, accounts made on the Register page use password_hash()
function check_password($pw, $hash) {
    return strpos($hash, '$2y$') === 0 ? password_verify($pw, $hash) : hash_equals($hash, hash('sha256', $pw));
}
function valid_date($d) { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function is_weekday($d) { return date('N', strtotime($d)) < 6; }
function clinic_slots() {
    $slots = [];
    for ($m = 8 * 60; $m < 13 * 60; $m += 30) $slots[sprintf('%02d:%02d', intdiv($m, 60), $m % 60)] = date('g:i A', mktime(intdiv($m, 60), $m % 60));
    return $slots;
}
function show_time($t) { return $t ? date('g:i A', strtotime($t)) : '-'; }
