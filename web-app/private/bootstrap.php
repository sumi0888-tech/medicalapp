<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
function envv(string $key, string $default = ''): string {
    static $config;
    if ($config === null) $config = array_replace(require __DIR__.'/config.php', require __DIR__.'/payment-config.php', is_file(__DIR__.'/config.local.php') ? require __DIR__.'/config.local.php' : []);
    $value = getenv($key);
    if ($value !== false) return $value;
    if (str_starts_with($key,'RAZORPAY_') && envv('APP_CONFIG_KEY')!=='') {
      require_once __DIR__.'/models/PaymentSettings.php';
      $saved=paymentSettings();
      $mode=$saved['mode']??'test';
      if(!empty($saved[$mode][$key]))return (string)$saved[$mode][$key];
    }
    return (string)($config[$key] ?? $default);
}
function db(): PDO { static $db; if(!$db){$db=new PDO(envv('DB_DSN'),envv('DB_USER'),envv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);$db->exec("SET time_zone = '+00:00'");}return $db; }
function q(string $sql,array $args=[]): PDOStatement {$s=db()->prepare($sql);$s->execute($args);return $s;}
function one(string $sql,array $args=[]): ?array {return q($sql,$args)->fetch()?:null;}
function respond($data,int $code=200): never {
 if (($_POST['_web_form'] ?? '') === '1' && defined('PORTAL_WEB_FORM')) {
   $op = $_GET['op'] ?? '';
   $base = '../../';
   $routes = ['login'=>'patient/dashboard.php','admin-login'=>'admin/dashboard.php','otp-request'=>'patient/otp.php','signup'=>'patient/dashboard.php','book'=>'patient/appointment.php','cancel'=>'patient/appointments.php','test-payment'=>'patient/appointments.php','admin-setting'=>'admin/settings.php','logout'=>'index.php'];
   $errors = ['login'=>'patient/login.php','admin-login'=>'admin/login.php','otp-request'=>'patient/register.php','signup'=>'patient/otp.php','book'=>'patient/book-appointment.php','cancel'=>'patient/appointments.php','test-payment'=>'patient/appointments.php','admin-setting'=>'admin/settings.php'];
   $path = $code<400 ? ($routes[$op]??'index.php') : ($errors[$op]??'index.php');
   if($code>=400) $_SESSION['flash']=(string)$data;
   if($op==='book' && $code<400) $path .= '?id='.rawurlencode($data['id']);
   header('Location: '.$base.$path, true,303); exit;
 }
 http_response_code($code);header('Content-Type: application/json');header('Cache-Control: no-store');echo json_encode(['success'=>$code<400,'data'=>$code<400?$data:null,'error'=>$code>=400?['message'=>$data]:null],JSON_THROW_ON_ERROR);exit;}
function fail(string $message,int $code=400): never {respond($message,$code);}
function body(): array {if(($_POST['_web_form']??'')==='1')return $_POST;$raw=file_get_contents('php://input');if(strlen($raw)>1048576)fail('Payload too large',413);$v=json_decode($raw,true);if(!is_array($v))fail('Invalid JSON');return $v;}
function id(): string {return bin2hex(random_bytes(16));}
function tx(callable $fn){db()->beginTransaction();try{$r=$fn();db()->commit();return $r;}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}}
function requirePost():void{if($_SERVER['REQUEST_METHOD']!=='POST')fail('Method not allowed',405);}
function sessionStart():void{session_set_cookie_params(['httponly'=>true,'secure'=>envv('APP_ENV')!=='development','samesite'=>'Strict','path'=>'/']);session_start();require_once __DIR__.'/models/PatientQR.php';$qr=qrRestoreSession();if(!$qr&&isset($_SESSION['last'])&&time()-$_SESSION['last']>1800){session_unset();session_regenerate_id(true);}$_SESSION['last']=time();$_SESSION['csrf']??=id();}
function csrf():void{if(!hash_equals($_SESSION['csrf']??'',$_SERVER['HTTP_X_CSRF_TOKEN']??$_POST['_csrf']??''))fail('Invalid CSRF token',403);}
function patient():string{if(empty($_SESSION['patient']))fail('Sign in required',401);$p=one('SELECT mobile FROM patients WHERE id=?',[$_SESSION['patient']]);if(!$p||$p['mobile']!==($_SESSION['mobile']??null)){session_unset();fail('Sign in again',401);}return $_SESSION['patient'];}
function admin():string{if(empty($_SESSION['admin']))fail('Admin sign in required',401);return $_SESSION['admin'];}
function device(): void {
    $key = envv('SYNC_API_KEY');
    // Apache/LiteSpeed may expose the forwarded header under a redirected name.
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($header === '') $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                $header = $value;
                break;
            }
        }
    }
    $reason = '';
    if (strlen($key) < 32) {
        $reason = 'SYNC_API_KEY missing or shorter than 32 characters';
    } elseif ($header === '') {
        $reason = 'Authorization header missing';
    } elseif (!preg_match('/^Bearer (.+)$/iD', $header, $matches)) {
        $reason = 'Invalid Bearer header format';
    } elseif (!hash_equals($key, $matches[1])) {
        $reason = 'API key mismatch';
    }
    if ($reason !== '') {
        // Never record credentials or request header values.
        error_log('Clinic router authentication failed: '.$reason);
        fail('Unauthorized device', 401);
    }
}
function rate(string $scope):void{$key=hash('sha256',$scope.($_SERVER['REMOTE_ADDR']??''));q('INSERT INTO auth_limits(bucket,attempts) VALUES (?,1) ON DUPLICATE KEY UPDATE attempts=IF(window_start < UTC_TIMESTAMP()-INTERVAL 15 MINUTE,1,attempts+1),window_start=IF(window_start < UTC_TIMESTAMP()-INTERVAL 15 MINUTE,UTC_TIMESTAMP(),window_start)',[$key]);if(one('SELECT attempts FROM auth_limits WHERE bucket=?',[$key])['attempts']>15)fail('Try again later',429);}
function appointmentClinicIdentifiers(string $patientId,string $doctorId): array {
    $row=one('SELECT CAST(p.internal_id AS CHAR) AS patient_internal_id,CAST(d.internal_id AS CHAR) AS doctor_internal_id,p.clinic_patient_id,d.clinic_doctor_id FROM patients p CROSS JOIN doctors d WHERE p.id=? AND d.id=?',[$patientId,$doctorId]);
    if(!$row)throw new RuntimeException('Appointment master missing');
    return $row;
}
function enqueue(string $kind,array $payload):void{
    if(in_array($kind,['appointment','cancel'],true)){
        $a=one('SELECT appointment_source FROM appointments WHERE id=?',[$payload['id']??'']);
        if(!$a||$a['appointment_source']!=='ONLINE')throw new RuntimeException('Only online bookings enter the outbox');
    }
    if($kind==='appointment')$payload=array_merge($payload,appointmentClinicIdentifiers($payload['patient_id'],$payload['doctor_id']));
    q('INSERT INTO outbox(event_id,kind,payload) VALUES (?,?,?)',[id(),$kind,json_encode($payload,JSON_THROW_ON_ERROR)]);}
function cleanPatient(array $p):array{return array_merge(json_decode($p['details'],true)?:[],['id'=>$p['id'],'name'=>$p['name'],'mobile'=>$p['mobile'],'registration'=>$p['registration']]);}
function cleanDoctor(array $d):array{return array_merge(['off'=>[],'visible'=>true],json_decode($d['details'],true)?:[],['id'=>$d['id'],'name'=>$d['name'],'fee'=>$d['fee_paise']/100,'active'=>(bool)$d['active']]);}
function cleanAppointment(array $a):array{return ['id'=>$a['id'],'patient'=>$a['patient_id'],'doctor'=>$a['doctor_id'],'date'=>$a['visit_date'],'amount'=>$a['amount_paise']===null?null:$a['amount_paise']/100,'status'=>match($a['status']){'CLINIC_RECORDED'=>'Clinic recorded','CONFIRMED'=>'Confirmed','COMPLETED'=>'Completed','CANCELLED'=>'Cancelled','CANCELLATION_REQUESTED'=>'Cancellation Requested','PAYMENT_PENDING'=>'Payment Pending',default=>'Pending Clinic Verification'},'payment'=>match($a['payment_status']){'UNKNOWN'=>'Not recorded','PAID'=>'Paid','NOT_REQUIRED'=>'Not Required','REFUND_PENDING'=>'Refund Pending','REFUNDED'=>'Refunded',default=>'Pending'},'token'=>$a['token'],'clinicId'=>$a['clinic_id'],'paymentId'=>$a['payment_id'],'followupOf'=>$a['followup_of'],'sync'=>$a['clinic_id']?'Synced':'Pending','payment_mode'=>$a['payment_mode']??null,'online_payment_mode'=>$a['online_payment_mode']??null,'method'=>($a['appointment_source']??'ONLINE')==='CLINIC'?null:($a['amount_paise']?'Online':'Free follow-up'),'source'=>($a['appointment_source']??'ONLINE')==='CLINIC'?'Clinic':'Online','createdAt'=>$a['created_at']];}
set_exception_handler(function(Throwable $e){error_log('Request failed: '.get_class($e));if(envv('APP_ENV')==='development' && envv('APP_DEBUG')==='1')error_log($e->getMessage().' at '.$e->getFile().':'.$e->getLine());respond('Unexpected server error',500);});
function gateway(string $path,?array $payload=null):array{
 if(!envv('RAZORPAY_KEY_ID')||!envv('RAZORPAY_KEY_SECRET'))fail('Payment provider not configured',503);
 $c=curl_init('https://api.razorpay.com/v1/'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_USERPWD=>envv('RAZORPAY_KEY_ID').':'.envv('RAZORPAY_KEY_SECRET'),CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>['Content-Type: application/json']]);if($payload!==null){curl_setopt($c,CURLOPT_POST,true);curl_setopt($c,CURLOPT_POSTFIELDS,json_encode($payload));}$raw=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);$r=json_decode((string)$raw,true);if($status<200||$status>=300||!is_array($r))throw new RuntimeException('Payment provider unavailable');return $r;
}
require_once __DIR__.'/models/PaymentTransaction.php';
function recordCaptured(string $orderId,string $paymentId):array{
 $payment=gateway('payments/'.rawurlencode($paymentId));
 if(($payment['id']??null)!==$paymentId||($payment['status']??'')!=='captured'||($payment['order_id']??'')!==$orderId||($payment['currency']??'')!=='INR')fail('Payment capture not confirmed',409);
 return tx(function()use($orderId,$paymentId,$payment){
    $o=one('SELECT * FROM payment_orders WHERE id=? FOR UPDATE',[$orderId]);
    if(!$o||$o['amount_paise']!=(int)$payment['amount'])throw new RuntimeException('Payment amount mismatch');
    $a=one('SELECT * FROM appointments WHERE id=? FOR UPDATE',[$o['appointment_id']]);
    if(!$a||$a['appointment_source']!=='ONLINE')throw new RuntimeException('Missing online appointment');
    $o['appointment_internal_id']=$a['internal_id']; // historical orders may predate numeric keys
    $method=paymentText($payment['method']??null,32);
    savePaymentTransaction($o,$payment);
    if($a['payment_id']===$paymentId){
        q("UPDATE appointments SET payment_mode='Online',online_payment_mode=COALESCE(online_payment_mode,?) WHERE id=?",[$method,$a['id']]);
        return one('SELECT * FROM appointments WHERE id=?',[$a['id']]);
    }
    if($a['status']!=='PAYMENT_PENDING'||$a['amount_paise']!=$o['amount_paise']||$a['payment_id']!==null)throw new RuntimeException('Invalid payment state');
    q("UPDATE appointments SET status='AWAITING_SYNC',payment_status='PAID',payment_id=?,payment_mode='Online',online_payment_mode=? WHERE id=?",[$paymentId,$method,$a['id']]);
    enqueue('appointment',['id'=>$a['id'],'patient_id'=>$a['patient_id'],'doctor_id'=>$a['doctor_id'],'date'=>$a['visit_date'],'amount_paise'=>(int)$a['amount_paise'],'payment_id'=>$paymentId,'payment_method'=>$method,'payment_mode'=>'Online','online_payment_mode'=>$method,'payment_recorded_date'=>date('Y-m-d')]);
    return one('SELECT * FROM appointments WHERE id=?',[$a['id']]);
 });
}

function totpStep(string $secret,string $code):?int{
 if(!preg_match('/^[0-9]{6}$/',$code))return null;
 $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$bits=0;$buffer=0;$key='';
 foreach(str_split(strtoupper(rtrim($secret,'='))) as $char){$v=strpos($alphabet,$char);if($v===false)return null;$buffer=($buffer<<5)|$v;$bits+=5;if($bits>=8){$bits-=8;$key.=chr(($buffer>>$bits)&255);$buffer&=(1<<$bits)-1;}}
 if(strlen($key)<16)return null;$now=intdiv(time(),30);
 foreach([-1,0,1] as $offset){$step=$now+$offset;$h=hash_hmac('sha1',pack('N2',0,$step),$key,true);$at=ord($h[19])&15;$n=(unpack('N',substr($h,$at,4))[1]&0x7fffffff)%1000000;if(hash_equals(str_pad((string)$n,6,'0',STR_PAD_LEFT),$code))return $step;}return null;
}

function validateAdminCaptcha(string $response): bool {
    if (envv('APP_ENV')==='development' && !envv('RECAPTCHA_SECRET_KEY')) return true;
    if (!envv('RECAPTCHA_SECRET_KEY') || $response==='') return false;
    $c=curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['secret'=>envv('RECAPTCHA_SECRET_KEY'),'response'=>$response]),CURLOPT_TIMEOUT=>15]);
    $result=json_decode((string)curl_exec($c),true);curl_close($c);
    return !empty($result['success']);
}
function bookingId(): string {
    return strtoupper(bin2hex(random_bytes(4)));
}




