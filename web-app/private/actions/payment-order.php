<?php
if($op==='payment-order'){
 $pid=patient();
$aid=$v['id']??'';
$a=one("SELECT * FROM appointments WHERE id=? AND patient_id=? AND appointment_source='ONLINE' AND status='PAYMENT_PENDING'",[$aid,$pid]);
if(!$a)fail('Booking not payable',409);

 if(!envv('RAZORPAY_KEY_ID')&&envv('APP_ENV')==='development')respond(['test'=>true]);

 $o=one('SELECT * FROM payment_orders WHERE appointment_id=?',[$aid]);

 if(!$o){$r=gateway('orders',['amount'=>(int)$a['amount_paise'],'currency'=>'INR','receipt'=>$aid,'notes'=>['booking_reference'=>$aid]]);
q('INSERT INTO payment_orders(id,appointment_id,amount_paise,appointment_internal_id) VALUES (?,?,?,?)',[$r['id'],$aid,$a['amount_paise'],$a['internal_id']]);
$o=['id'=>$r['id'],'amount_paise'=>$a['amount_paise']];
}
 respond(['key'=>envv('RAZORPAY_KEY_ID'),'order_id'=>$o['id'],'amount'=>(int)$o['amount_paise'],'currency'=>'INR','booking_reference'=>$aid]);

}

