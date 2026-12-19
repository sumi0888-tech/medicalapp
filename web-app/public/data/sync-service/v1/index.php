<?php
require __DIR__.'/../../../../private/bootstrap.php';
device();$op=$_GET['op']??'';
if($op==='pull'){respond(array_map(function($r){$r['payload']=json_decode($r['payload'],true);return $r;},q('SELECT event_id,kind,payload FROM outbox WHERE acked_at IS NULL ORDER BY id LIMIT 100')->fetchAll()));}
requirePost();$v=body();
if($op==='heartbeat'){
    // Authorized router diagnostics: no credentials, SQL text or patient data in the response.
    $stage='DB_CONNECT';
    try {
        db();
        $stage='HEARTBEAT_WRITE';
        q("INSERT INTO router_health(device_id) VALUES ('clinic') ON DUPLICATE KEY UPDATE last_seen=UTC_TIMESTAMP()");
    } catch (Throwable $e) {
        $state='UNKNOWN';
        $driver='UNKNOWN';
        if ($e instanceof PDOException) {
            $info=$e->errorInfo ?? [];
            $candidate=(string)($info[0] ?? $e->getCode());
            if (preg_match('/^[A-Z0-9]{5}$/D',$candidate)) $state=$candidate;
            $candidate=(string)($info[1] ?? '');
            if (preg_match('/^[0-9]{1,6}$/D',$candidate)) $driver=$candidate;
        }
        $kind=$e instanceof PDOException ? 'PDO' : ($e instanceof Error ? 'PHP_ERROR' : 'EXCEPTION');
        $diagnostic=$stage.' / '.$kind.' / SQLSTATE '.$state.' / driver '.$driver;
        error_log('Clinic heartbeat failed: '.$diagnostic);
        fail('Heartbeat failed: '.$diagnostic,500);
    }
    respond(true);
}
if($op==='ack'){q('UPDATE outbox SET acked_at=UTC_TIMESTAMP() WHERE event_id=?',[$v['event_id']??'']);respond(true);}
if($op==='update-token'){tx(function()use($v){$a=one('SELECT * FROM appointments WHERE id=? FOR UPDATE',[$v['id']??'']);if(!$a||!in_array($a['status'],['AWAITING_SYNC','CONFIRMED','CANCELLATION_REQUESTED']))throw new RuntimeException('Invalid appointment');$token=filter_var($v['token']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$clinic=(string)($v['clinic_id']??'');if(!$token||!$clinic)throw new RuntimeException('Invalid token');if($a['clinic_id']&&($a['clinic_id']!==$clinic||(int)$a['token']!==$token))throw new RuntimeException('Conflicting token');q("UPDATE appointments SET clinic_id=?,token=?,status=IF(status='CANCELLATION_REQUESTED',status,'CONFIRMED') WHERE id=?",[$clinic,$token,$a['id']]);});respond(true);}
if($op==='push'){tx(function()use($v){foreach($v['patients']??[] as $p){q('INSERT INTO patients(id,registration,mobile,name,details) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE registration=IF(id=VALUES(id),VALUES(registration),registration),mobile=IF(id=VALUES(id),VALUES(mobile),mobile),name=IF(id=VALUES(id),VALUES(name),name),details=IF(id=VALUES(id),VALUES(details),details)',[$p['id'],$p['registration'],$p['mobile'],$p['name'],json_encode($p['details'])]);}foreach($v['doctors']??[] as $d)q('INSERT INTO doctors(id,name,fee_paise,active,details) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),fee_paise=VALUES(fee_paise),active=VALUES(active),details=VALUES(details)',[$d['id'],$d['name'],$d['fee_paise'],$d['active'],json_encode($d['details'])]);foreach($v['appointments']??[] as $a){if(in_array($a['status']??'',['COMPLETED','CANCELLED'],true))q("UPDATE appointments SET status=?,payment_status=IF(?='CANCELLED' AND payment_status='PAID','REFUND_PENDING',payment_status) WHERE id=? AND clinic_id IS NOT NULL AND status NOT IN ('CANCELLED','COMPLETED')",[$a['status'],$a['status'],$a['id']]);}foreach($v['tokens']??[] as $t)q('INSERT INTO running_tokens(doctor_id,visit_date,token) VALUES (?,?,?) ON DUPLICATE KEY UPDATE token=VALUES(token),updated_at=UTC_TIMESTAMP(6)',[$t['doctor_id'],$t['visit_date'],$t['token']]);});respond(true);}
fail('Unknown sync operation',404);
