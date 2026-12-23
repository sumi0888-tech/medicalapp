<?php
if($op==='otp-request'){rate('otp');
if(($_POST['_web_form']??'')==='1')$_SESSION['registration_draft']=array_intersect_key($v,array_flip(['name','mobile','gender','dob','address','city','state','title']));
$mobile=trim($v['mobile']??'');
if(!preg_match('/^[0-9]{10}$/',$mobile))fail('Invalid mobile');
$dev=envv('APP_ENV')==='development';
$code=$dev?'123456':(string)random_int(100000,999999);
if(!$dev){$url=envv('SMS_API_URL');
$key=envv('SMS_API_KEY');
if(!str_starts_with($url,'https://')||!$key)fail('SMS provider not configured',503);
$c=curl_init($url);
curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['mobile'=>$mobile,'message'=>'Your Anuj Nursing Home registration verification code is '.$code]),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],CURLOPT_TIMEOUT=>15]);
curl_exec($c);
$http=curl_getinfo($c,CURLINFO_HTTP_CODE);
curl_close($c);
if($http<200||$http>=300)fail('SMS delivery request failed',503);
}$challenge=id();
q('INSERT INTO otp_challenges(id,mobile,code_hash,expires_at) VALUES (?,?,?,UTC_TIMESTAMP()+INTERVAL 5 MINUTE)',[$challenge,$mobile,password_hash($code,PASSWORD_DEFAULT)]);
$_SESSION['otp']=$challenge;
respond($dev?['challenge'=>$challenge,'development_code'=>$code]:['challenge'=>$challenge]);
}
