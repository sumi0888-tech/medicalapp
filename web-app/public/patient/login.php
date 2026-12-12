<?php
require __DIR__.'/../includes/common.php';
 $prefix='../';
 $title='Patient login';
 include __DIR__.'/../../private/views/header.php';
 ?>
<main class="wrap section"><section class="card"><h1>Patient login</h1><?php flash(); formStart('login'); ?><div class="field"><label>Registration number<input name="registration" required autocomplete="username"></label></div><div class="field"><label>Registered mobile number<input name="mobile" type="tel" pattern="[0-9]{10}" required autocomplete="tel"></label></div><button class="btn">Login</button></form><p>New patient? <a href="register.php">Register here</a></p></section></main>
<?php include __DIR__.'/../../private/views/footer.php'; ?>
