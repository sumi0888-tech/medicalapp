<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
require_once __DIR__.'/../../private/models/PaymentSettings.php';
header('Cache-Control: no-store');
$prefix='../'; $title='Reset test data'; $area='admin';
// Only enable on a database containing disposable test records, never actual clinic data.
$enabled=envv('ALLOW_TEST_DATA_RESET')==='1';
$settings=paymentSettings();
$gatewayId=envv('RAZORPAY_KEY_ID');
$blocked=($settings['mode']??'test')!=='test' || ($gatewayId!==''&&!str_starts_with($gatewayId,'rzp_test_'));
$tables=['payment_orders','appointments','outbox','inbox','running_tokens','router_health','otp_challenges','patients'];
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf();
    if(!$enabled||$blocked){http_response_code(403);exit('Test reset disabled.');}
    $admin=one('SELECT * FROM admins WHERE username=?',[$_SESSION['admin']]);
    rate('admin-reset');
    $step=totpStep($admin['totp_secret']??'',(string)($_POST['totp']??''));
    if(($_POST['confirm']??'')!=='RESET TEST DATA'||empty($_POST['backup'])||empty($_POST['paused'])||
       !$admin||!password_verify((string)($_POST['password']??''),$admin['password_hash'])||
       $step===null){
        $error='Confirmation or authentication failed. Use a fresh authenticator code.';
    } else {
        try {
            tx(function()use($tables,$admin,$step){
                if(q('UPDATE admins SET last_totp_step=? WHERE username=? AND last_totp_step<?',[$step,$admin['username'],$step])->rowCount()!==1)
                    throw new RuntimeException('Authenticator code already used.');
                foreach($tables as $table)q('DELETE FROM '.$table);
                q('INSERT INTO audit_log(actor,action,object_id) VALUES (?,?,?)',[$admin['username'],'test.data.reset','web-database']);
            });
            $_SESSION['flash']='Test data reset completed. Doctors, administrator accounts and configuration retained.';
            header('Location: reset-data.php',true,303);exit;
        }catch(Throwable $e){error_log('Test data reset failed: '.get_class($e));$error='Reset failed. No changes committed. Use a fresh code and check the server log.';}
    }
}
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<section class="card">
<h2>Reset disposable test records</h2>
<p>This permanently removes all web patient records, appointments, payment records, tokens, OTP challenges and sync queues. It does not clear the clinic SQL Server or refund payments. Doctors, administrator accounts, website settings, payment configuration and audit history are retained.</p>
<p>Never use with real patient or payment data. Before resetting, take a database backup, stop the clinic router, stop incoming web bookings and payment callbacks, and clear the disposable clinic test database separately before restarting synchronization.</p>
<?php if(!$enabled): ?><p>Disabled. To enable on a disposable test database, set <code>ALLOW_TEST_DATA_RESET</code> to <code>1</code> in private/config.local.php.</p>
<?php elseif($blocked): ?><p>Reset blocked while live or unknown payment configuration is active.</p>
<?php else: ?>
<ul><?php foreach($tables as $table): ?><li><?= e($table) ?>: <?= e(one('SELECT COUNT(*) AS n FROM '.$table)['n']) ?></li><?php endforeach; ?></ul>
<?php if($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf']) ?>">
<label><input type="checkbox" name="backup" value="1" required> I backed up this disposable test database; it contains no real patient or payment records.</label>
<label><input type="checkbox" name="paused" value="1" required> Router, website booking traffic and payment callbacks are stopped.</label>
<div class="field"><label>Type RESET TEST DATA<input name="confirm" required autocomplete="off"></label></div>
<div class="field"><label>Admin password<input type="password" name="password" required autocomplete="current-password"></label></div>
<div class="field"><label>Authenticator code<input name="totp" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="one-time-code"></label></div>
<button class="btn" type="submit">Permanently reset test data</button></form>
<?php endif; ?>
</section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
