<?php
// Shared page frame: header, menu, flash message, footer
function page_start($title) {
    $u = user();
    $menu = !$u ? ['index.php' => 'Home', 'login.php' => 'Log in', 'register.php' => 'Register']
        : ['dashboard.php' => 'Dashboard', 'appointments.php' => 'Appointments', 'prescriptions.php' => 'Prescriptions', 'certificates.php' => 'Certificates'];
    if ($u && $u['role'] === 'admin') $menu['reasons.php'] = 'Visit reasons';
    $here = basename($_SERVER['SCRIPT_NAME']);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>DocQueue | ' . e($title) . '</title><link rel="icon" href="images/logo.png">'
       . '<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">'
       . '<link rel="stylesheet" href="css/style.css"></head><body>'
       . '<header class="topbar"><img src="images/logo.png" alt="CHMSU seal" class="logo"><div class="brand"><b>Carlos Hilado Memorial State University</b>'
       . '<span>Empowering youth for a just and sustainable world</span></div>';
    if ($u) echo '<div class="who"><span>' . e($u['name']) . '</span><button type="button" class="btn alt" id="logoutBtn">Log out</button></div>';
    echo '</header><nav class="menu"><a class="logoText" href="' . ($u ? 'dashboard.php' : 'index.php') . '">DocQueue</a>';
    foreach ($menu as $file => $label) echo '<a href="' . $file . '"' . ($file === $here ? ' class="on"' : '') . '>' . $label . '</a>';
    echo '</nav><main>';
    if (isset($_SESSION['flash'])) { echo '<section class="wrap"><p class="note ' . $_SESSION['flash'][1] . '">' . e($_SESSION['flash'][0]) . '</p></section>'; unset($_SESSION['flash']); }
}
function page_end() {
    echo '</main><footer>DocQueue for the CHMSU University Clinic.</footer>';
    if (user()) {
        echo '<dialog id="logoutDialog" class="modal"><h3>Log out?</h3><p>You will need to log in again to book a visit or see your prescriptions.</p>'
           . '<div class="modalActions"><button type="button" class="btn alt" id="logoutNo">Stay logged in</button><a class="btn" href="logout.php">Yes, log out</a></div></dialog>'
           . '<script>const logoutDialog = document.getElementById("logoutDialog");'
           . 'document.getElementById("logoutBtn").onclick = () => logoutDialog.showModal();'
           . 'document.getElementById("logoutNo").onclick = () => logoutDialog.close();</script>';
    }
    echo '</body></html>';
}
