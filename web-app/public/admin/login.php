<?php
require __DIR__.'/../includes/common.php';
$prefix='../';
$title='Admin login';
include __DIR__.'/../../private/views/header.php';
 ?>
<main class="wrap section"><section class="card"><h1>Administration login</h1><?php flash();formStart('admin-login'); ?><div class="field"><label>Username<input name="username" required autocomplete="username"></label></div><div class="field"><label>Password<input name="password" type="password" required autocomplete="current-password"></label></div><div class="field"><label>Authenticator code<input name="totp" autocomplete="one-time-code"></label></div>
<?php if(envv('RECAPTCHA_SITE_KEY')): ?><script src="https://www.google.com/recaptcha/api.js" async defer></script><div class="g-recaptcha" data-sitekey="<?= e(envv('RECAPTCHA_SITE_KEY')) ?>"></div><?php endif; ?>
<button class="btn">Sign in</button></form></section></main><?php include __DIR__.'/../../private/views/footer.php'; ?>
