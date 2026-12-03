<?php
// Ends the session so protected pages need a new login
session_start();
$_SESSION = [];
session_destroy();
header('Location: login.php?out=1');
exit;
