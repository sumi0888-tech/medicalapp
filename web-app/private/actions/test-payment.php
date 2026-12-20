<?php
if($op==='test-payment'){if(envv('APP_ENV')!=='development')fail('Test payment disabled',403);
$pid=patient();
$aid=$v['id']??'';
tx(function()use($pid,$aid){$a=one('SELECT * FROM appointments WHERE id=? AND patient_id=? FOR UPDATE',[$aid,$pid]);
if(!$a||$a['appointment_source']!=='ONLINE')throw new RuntimeException('Not found');
if($a['payment_status']==='PAID')return;
if($a['status']!=='PAYMENT_PENDING')throw new RuntimeException('Invalid state');
$payment='test_'.$aid;
q("UPDATE appointments SET status='AWAITING_SYNC',payment_status='PAID',payment_id=?,payment_mode='Online' WHERE id=?",[$payment,$aid]);
enqueue('appointment',['id'=>$aid,'patient_id'=>$pid,'doctor_id'=>$a['doctor_id'],'date'=>$a['visit_date'],'amount_paise'=>(int)$a['amount_paise'],'payment_id'=>$payment,'payment_method'=>'test','payment_recorded_date'=>date('Y-m-d')]);
});
respond(cleanAppointment(one('SELECT * FROM appointments WHERE id=?',[$aid])));
}



