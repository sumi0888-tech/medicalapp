<?php
// The raw locally generated QR credential is never stored in the web database.
function issuePatientQR(array $p):array {
    $row=one('SELECT internal_id,registration,mobile,clinic_history_synced_at FROM patients WHERE clinic_patient_id=? FOR UPDATE',[(string)($p['clinic_patient_id']??'')]);
    if(!$row||(string)$row['registration']!==(string)($p['registration_no']??'')||$row['mobile']!==($p['phone']??null)||$row['clinic_history_synced_at']===null)throw new RuntimeException('Patient or appointment history not synchronized');
    $hash=$p['qr_key']??null;
    if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))throw new RuntimeException('Invalid QR key');
    q('UPDATE patients SET qr_key=? WHERE internal_id=?',[$hash,$row['internal_id']]);
    return ['accepted'=>true];
}
function lookupQR(string $token):?array {
    if(!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
    return one('SELECT id,internal_id,qr_key FROM patients WHERE qr_key=?',[hash('sha256',$token)]);
}
