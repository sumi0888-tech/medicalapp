<?php
declare(strict_types=1);
require_once __DIR__.'/../../private/bootstrap.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Content-Type: text/html; charset=UTF-8');
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off') { http_response_code(403); exit('HTTPS required.'); }
$key=envv('ADMIN_SETUP_KEY');
if(strlen($key)<32 || one('SELECT username FROM admins LIMIT 1')) { http_response_code(404); exit('Setup unavailable.'); }
sessionStart();
function esc($v): string { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function base32secret(): string {
 $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $out='';
 foreach(str_split(random_bytes(32)) as $b) $out.=$alphabet[ord($b)&31];
 return $out;
}
$error=''; $done=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf']??'',$_POST['_csrf']??'') || !hash_equals($key,(string)($_POST['setup_key']??''))) { http_response_code(403); exit('Invalid setup authorization.'); }
 if(isset($_POST['enroll'])){
   $_SESSION['setup_secret']=base32secret();
 } elseif(isset($_POST['create'])){
   $user=trim((string)($_POST['username']??'')); $password=(string)($_POST['password']??''); $secret=$_SESSION['setup_secret']??'';
   $step=totpStep($secret,(string)($_POST['totp']??''));
   if(!preg_match('/^[a-zA-Z0-9_.-]{3,64}$/D',$user)||strlen($password)<14||strlen($password)>72||$password!==($_POST['confirm']??'')||$step===null){$error='Check username, matching password (14–72 bytes), and authenticator code.';}
   else {
     $lock=one("SELECT GET_LOCK('medical_admin_setup',10) AS acquired");
     if((int)($lock['acquired']??0)!==1){http_response_code(503);exit('Setup busy.');}
     try {
       if(one('SELECT username FROM admins LIMIT 1')){http_response_code(409);exit('Admin already exists.');}
       q('INSERT INTO admins(username,password_hash,totp_secret,last_totp_step) VALUES (?,?,?,?)',[$user,password_hash($password,PASSWORD_DEFAULT),$secret,$step]);
       unset($_SESSION['setup_secret']); $done=true;
     } finally {q("SELECT RELEASE_LOCK('medical_admin_setup')");}
   }
 }
}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>One-time admin setup</title><style>body{font:16px system-ui;max-width:560px;margin:40px auto;padding:20px}label,input{display:block}input{width:100%;box-sizing:border-box;padding:10px;margin:6px 0 16px}button{padding:12px}code{overflow-wrap:anywhere}</style><h1>One-time admin setup</h1>
<?php if($done): ?><p>Admin created. Remove ADMIN_SETUP_KEY from private/config.local.php and delete this setup page. Wait for the next authenticator code before signing in.</p><a href="login.php">Admin login</a>
<?php else: ?><p><?=esc($error)?></p><form method="post"><input type="hidden" name="_csrf" value="<?=esc($_SESSION['csrf'])?>"><label>Private setup key<input type="password" name="setup_key" required autocomplete="off"></label>
<?php if(empty($_SESSION['setup_secret'])): ?><button name="enroll" value="1">Begin setup</button>
<?php else: ?><p>In your authenticator app, add a time-based account manually using this secret:</p><p><code><?=esc($_SESSION['setup_secret'])?></code></p><label>Username<input name="username" value="admin" required></label><label>Password<input type="password" name="password" autocomplete="new-password" minlength="14" required></label><label>Confirm password<input type="password" name="confirm" autocomplete="new-password" required></label><label>Six-digit authenticator code<input name="totp" inputmode="numeric" pattern="[0-9]{6}" required></label><button name="create" value="1">Create admin</button><?php endif; ?></form><?php endif; ?></html>
