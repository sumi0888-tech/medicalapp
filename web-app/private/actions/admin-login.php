<?php
if($op==='admin-login'){rate('admin');
if(!validateAdminCaptcha($v['g-recaptcha-response']??''))fail('CAPTCHA verification failed',401);
$a=one('SELECT * FROM admins WHERE username=?',[$v['username']??'']);
if(!$a||!password_verify($v['password']??'',$a['password_hash']))fail('Sign in failed',401);
if(envv('APP_ENV')!=='development'||!empty($a['totp_secret'])){$step=totpStep($a['totp_secret']??'',(string)($v['totp']??''));
if($step===null||q('UPDATE admins SET last_totp_step=? WHERE username=? AND last_totp_step<?',[$step,$a['username'],$step])->rowCount()!==1)fail('Invalid authentication code',401);
}qrEndSession();
 session_regenerate_id(true);
$_SESSION['admin']=$a['username'];
respond(true);
}

