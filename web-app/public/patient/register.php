<?php
require __DIR__.'/../includes/common.php';
 $prefix='../';
 $title='New patient registration';
 include __DIR__.'/../../private/views/header.php';
 ?>
<main class="wrap section"><section class="card"><h1>Register patient</h1><?php flash(); formStart('otp-request'); ?><div class="field"><label>Full name<input name="name" required maxlength="150"></label></div><div class="field"><label>Mobile<input name="mobile" type="tel" pattern="[0-9]{10}" required></label></div><div class="field"><label>Date of birth<input type="date" name="dob"></label></div><div class="field"><label>Gender<select name="gender"><option>Female</option><option>Male</option><option>Other</option></select></label></div><div class="field"><label>Address<input name="address"></label></div><button class="btn">Send registration OTP</button></form></section></main>
<?php include __DIR__.'/../../private/views/footer.php'; ?>
