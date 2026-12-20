<?php
if($op==='signup'){rate('signup');
$p=$v['patient']??$_SESSION['registration_draft']??[];
$challenge=$_SESSION['otp']??'';
$o=one('SELECT * FROM otp_challenges WHERE id=? AND used=0 AND expires_at>UTC_TIMESTAMP()',[$challenge]);
if(!$o||$o['attempts']>=5)fail('OTP expired');
q('UPDATE otp_challenges SET attempts=attempts+1 WHERE id=?',[$challenge]);
if(!password_verify($v['otp']??'',$o['code_hash'])||($p['mobile']??'')!==$o['mobile'])fail('Invalid OTP');
$name=trim($p['name']??'');
if(!$name||strlen($name)>150)fail('Name required');
$pid=id();
$details=array_intersect_key($p,array_flip(['gender','dob','father','mother','address','city','state','title']));
tx(function()use($challenge,$pid,$o,$name,$details){if(q('UPDATE otp_challenges SET used=1 WHERE id=? AND used=0',[$challenge])->rowCount()!==1)throw new RuntimeException('OTP consumed');
q('INSERT INTO patients(id,mobile,name,details) VALUES (?,?,?,?)',[$pid,$o['mobile'],$name,json_encode($details)]);
enqueue('registration',['id'=>$pid,'mobile'=>$o['mobile'],'name'=>$name,'details'=>$details]);
});
qrEndSession();
 session_regenerate_id(true);
$_SESSION['patient']=$pid;
$_SESSION['mobile']=$o['mobile'];
unset($_SESSION['otp'],$_SESSION['registration_draft']);
respond(['id'=>$pid]);
}

