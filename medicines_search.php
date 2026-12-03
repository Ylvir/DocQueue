<?php
require 'includes/auth.php';
header('Content-Type: application/json');
if (!user() || user()['role'] !== 'admin') { http_response_code(403); echo '[]'; exit; }
$q = trim($_GET['q'] ?? '');
if ($q === '') { echo '[]'; exit; }
$like = '%' . strtr($q, ['\\' => '\\\\', '%' => '\%', '_' => '\_']) . '%';
$found = rows($conn, "SELECT generic_name FROM medicines WHERE generic_name LIKE ? ORDER BY generic_name LIMIT 8", 's', [$like]);
echo json_encode(array_column($found, 'generic_name'));
