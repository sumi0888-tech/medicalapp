<?php
// The raw locally generated QR credential is never stored in the web database.
function issuePatientQR(array $p):array {
    $row=one('SELECT internal_id,registration,mobile,clinic_history_synced_at FROM patients WHERE clinic_patient_id=? FOR UPDATE',[(string)($p['clinic_patient_id']??'')]);
    if(!$row||(string)$row['registration']!==(string)($p['registration_no']??'')||$row['mobile']!==($p['phone']??null)||$row['clinic_history_synced_at']===null)throw new RuntimeException('Patient or appointment history not synchronized');
    $hash=$p['qr_key']??null;
    if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))throw new RuntimeException('Invalid QR key');
    q('UPDATE patients SET qr_key=? WHERE internal_id=?',[$hash,$row['internal_id']]);
    q('DELETE FROM patient_qr_sessions WHERE patient_internal_id=? AND qr_key<>?',[$row['internal_id'],$hash]);
    return ['accepted'=>true];
}
function lookupQR(string $token):?array {
    if(!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
    return one('SELECT id,internal_id,mobile,qr_key FROM patients WHERE qr_key=?',[hash('sha256',$token)]);
}


// Separate random browser credential. No application-level timeout; browser
// cookie expiry is refreshed on each authenticated visit.
function qrCookieOptions(int $expires):array {
    return ['expires'=>$expires,'path'=>'/','secure'=>envv('APP_ENV')!=='development','httponly'=>true,'samesite'=>'Strict'];
}
function qrBrowserToken():?string {
    $v=$_COOKIE['clinic_qr_session']??null;
    return is_string($v)&&preg_match('/^[a-f0-9]{64}$/D',$v)?$v:null;
}
function qrEndSession():void {
    $token=qrBrowserToken();
    if($token!==null)q('DELETE FROM patient_qr_sessions WHERE session_digest=?',[hash('sha256',$token)]);
    if(isset($_COOKIE['clinic_qr_session']))setcookie('clinic_qr_session','',qrCookieOptions(time()-3600));
    if(!empty($_SESSION['qr_authenticated']))unset($_SESSION['patient'],$_SESSION['mobile']);
    unset($_COOKIE['clinic_qr_session'],$_SESSION['qr_authenticated']);
}
function qrRestoreSession():?array {
    $token=qrBrowserToken();
    $p=$token===null?null:one('SELECT p.id,p.mobile FROM patient_qr_sessions s JOIN patients p ON p.internal_id=s.patient_internal_id AND p.qr_key=s.qr_key WHERE s.session_digest=?',[hash('sha256',$token)]);
    if(!$p){
        if(!empty($_SESSION['qr_authenticated'])){unset($_SESSION['patient'],$_SESSION['mobile'],$_SESSION['qr_authenticated']);session_regenerate_id(true);}
        if(isset($_COOKIE['clinic_qr_session']))qrEndSession();
        return null;
    }
    setcookie('clinic_qr_session',$token,qrCookieOptions(time()+365*86400));
    if(empty($_SESSION['qr_authenticated'])||($_SESSION['patient']??null)!==$p['id']){
        session_unset();session_regenerate_id(true);
    }
    unset($_SESSION['admin']);
    $_SESSION['patient']=$p['id'];$_SESSION['mobile']=$p['mobile'];$_SESSION['qr_authenticated']=true;
    return $p;
}
function qrStartSession(array $p):void {
    qrEndSession();
    $token=bin2hex(random_bytes(32));
    q('INSERT INTO patient_qr_sessions(session_digest,patient_internal_id,qr_key) VALUES(?,?,?)',[hash('sha256',$token),$p['internal_id'],$p['qr_key']]);
    setcookie('clinic_qr_session',$token,qrCookieOptions(time()+365*86400));
    session_unset();session_regenerate_id(true);
    $_SESSION['patient']=$p['id'];$_SESSION['mobile']=$p['mobile'];$_SESSION['qr_authenticated']=true;
    $_SESSION['last']=time();$_SESSION['csrf']=id();
}
