<?php
if($op==='login'){rate('patient');
$p=one('SELECT * FROM patients WHERE registration=? AND mobile=?',[strtoupper(trim($v['registration']??'')),trim($v['mobile']??'')]);
if(!$p)fail('Registration number and mobile do not match',401);
qrEndSession();
 session_regenerate_id(true);
$_SESSION['patient']=$p['id'];
$_SESSION['mobile']=$p['mobile'];
respond(['id'=>$p['id']]);
}

