<?php
require __DIR__.'/../includes/common.php';
 if(empty($_SESSION['registration_draft'])){header('Location: register.php');
exit;
} $prefix='../';
 $title='Verify registration';
 include __DIR__.'/../../private/views/header.php';
 ?>
<main class="wrap section"><section class="card"><h1>Verify mobile number</h1><?php flash(); ?><p>OTP sent to <?= e($_SESSION['registration_draft']['mobile']) ?>. <?php if(envv('APP_ENV')==='development'): ?>Development OTP: 123456<?php endif; ?></p><?php formStart('signup'); ?><label>OTP<input name="otp" pattern="[0-9]{6}" required autocomplete="one-time-code"></label><button class="btn">Verify and register</button></form><a href="register.php">Change details / resend</a></section></main>
<?php include __DIR__.'/../../private/views/footer.php'; ?>
