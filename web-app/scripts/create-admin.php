<?php
require __DIR__.'/../private/bootstrap.php';
if(PHP_SAPI!=='cli')exit(1);
$user=$argv[1]??'';$password=getenv('ADMIN_PASSWORD')?:'';
if(!$user||strlen($password)<14)exit("Set ADMIN_PASSWORD (14+ chars) and supply username.\n");
$secret=getenv('ADMIN_TOTP_SECRET')?:null;if(envv('APP_ENV')!=='development'&&(!$secret||strlen($secret)<26))exit("Set a securely generated base32 ADMIN_TOTP_SECRET and enroll authenticator before production.\n");q('INSERT INTO admins(username,password_hash,totp_secret) VALUES (?,?,?)',[$user,password_hash($password,PASSWORD_DEFAULT),$secret]);
echo "Admin created\n";
