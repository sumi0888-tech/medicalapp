<?php
if($op==='cancel'){$pid=patient();
$aid=$v['id']??'';
tx(function()use($pid,$aid){$a=one('SELECT * FROM appointments WHERE id=? AND patient_id=? FOR UPDATE',[$aid,$pid]);
if($a&&$a['appointment_source']!=='ONLINE')fail('Clinic appointment must be managed at the clinic',409);
if(!$a||!in_array($a['status'],['CONFIRMED','AWAITING_SYNC']))throw new RuntimeException('Invalid cancellation');
q("UPDATE appointments SET status='CANCELLATION_REQUESTED' WHERE id=?",[$aid]);
enqueue('cancel',['id'=>$aid]);
});
respond(true);
}

