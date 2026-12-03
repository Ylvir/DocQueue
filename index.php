<?php require 'includes/auth.php'; require 'includes/layout.php'; page_start('Home'); ?>
<section class="hero"><img src="images/logo.png" class="heroLogo" alt="CHMSU seal"><div><h1>DocQueue</h1>
<p>Book a visit to the university clinic and see which days still have room before you go, so you never have to guess how long the line will be.</p>
<?php if (user()): ?><a class="btn alt" href="dashboard.php">Go to dashboard</a>
<?php else: ?><a class="btn alt" href="login.php">Log in</a> <a class="btn" href="register.php">Register</a><?php endif; ?></div></section>
<section class="wrap"><div class="cols">
<div class="card"><h3>Book online</h3><p>Pick a weekday, tell the clinic why you are coming, and get a queue number. Each day takes up to 10 visits.</p></div>
<div class="card"><h3>Prescriptions</h3><p>See the medicines the nurse or doctor prescribed to you.</p></div>
<div class="card"><h3>Certificates</h3><p>Request a medical certificate and track when it is ready for pickup.</p></div></div>
<div class="card"><h3>Clinic hours</h3><p>Monday to Friday, 8:00 AM to 1:00 PM. Closed on weekends. Bring your school ID.</p></div></section>
<?php page_end();
