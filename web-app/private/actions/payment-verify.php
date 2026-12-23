<?php
if($op==='payment-verify'){
 $pid=patient();
$o=one('SELECT po.* FROM payment_orders po JOIN appointments a ON a.id=po.appointment_id WHERE po.id=? AND a.patient_id=?',[$v['razorpay_order_id']??'',$pid]);
if(!$o)fail('Order not found',404);
if(isset($v['booking_reference'])&&(!is_string($v['booking_reference'])||$v['booking_reference']!==$o['appointment_id']))fail('Booking reference mismatch',409);
$pay=$v['razorpay_payment_id']??'';
$sig=$v['razorpay_signature']??'';
if(!envv('RAZORPAY_KEY_SECRET')||!hash_equals(hash_hmac('sha256',$o['id'].'|'.$pay,envv('RAZORPAY_KEY_SECRET')),$sig))fail('Payment signature invalid',403);
respond(cleanAppointment(recordCaptured($o['id'],$pay)));

}
