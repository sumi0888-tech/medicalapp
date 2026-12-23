<?php
if($op==='state'){
 $area=$_GET['area']??'public';
$p=[];
$a=[];
$identity=null;

 if($area==='patient'&&!empty($_SESSION['patient'])){$identity=patient();
$p=q('SELECT * FROM patients WHERE id=?',[$identity])->fetchAll();
$a=q('SELECT * FROM appointments WHERE patient_id=? ORDER BY created_at DESC',[$identity])->fetchAll();
if(envv('APP_ENV')!=='development')foreach($p as &$row)$row['details']='{}';
unset($row);
}
 if($area==='admin'&&!empty($_SESSION['admin'])){admin();
$p=q('SELECT * FROM patients ORDER BY name LIMIT 500')->fetchAll();
$a=q('SELECT * FROM appointments ORDER BY created_at DESC LIMIT 500')->fetchAll();
}
 $settings=[];
foreach(q('SELECT setting_key,value FROM portal_settings')->fetchAll() as $r)$settings[$r['setting_key']]=json_decode($r['value'],true);
respond(['content'=>$settings['content']??new stdClass(),'widgets'=>$settings['widgets']??new stdClass(),'menus'=>$settings['menus']??null,'csrf'=>$_SESSION['csrf'],'authenticated'=>$area==='admin'?!empty($_SESSION['admin']):$identity!==null,'activePatient'=>$identity,'patients'=>array_map('cleanPatient',$p),'doctors'=>array_map('cleanDoctor',q('SELECT * FROM doctors')->fetchAll()),'appointments'=>array_map('cleanAppointment',$a),'tokens'=>q('SELECT * FROM running_tokens')->fetchAll(),'router'=>$area==='admin'&&!empty($_SESSION['admin'])?q('SELECT * FROM router_health')->fetchAll():[]]);

}
