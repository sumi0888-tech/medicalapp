<?php
require __DIR__.'/../private/bootstrap.php';
if(PHP_SAPI!=='cli')exit(1);
$user=$argv[1]??'';$password=getenv('ADMIN_PASSWORD')?:'';
if(!$user||strlen($password)<14)exit("Set ADMIN_PASSWORD (14+ chars) and supply username.\n");
q('INSERT INTO admins(username,password_hash) VALUES (?,?)',[$user,password_hash($password,PASSWORD_DEFAULT)]);
echo "Admin created\n";
