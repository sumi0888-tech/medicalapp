<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
function envv(string $k, string $default=''): string { $v=getenv($k); return $v===false?$default:$v; }
function db(): PDO { static $db; if(!$db){$db=new PDO(envv('DB_DSN'),envv('DB_USER'),envv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);$db->exec("SET time_zone = '+00:00'");}return $db; }
function q(string $sql,array $args=[]): PDOStatement {$s=db()->prepare($sql);$s->execute($args);return $s;}
function one(string $sql,array $args=[]): ?array {return q($sql,$args)->fetch()?:null;}
function respond($data,int $code=200): never {http_response_code($code);header('Content-Type: application/json');header('Cache-Control: no-store');echo json_encode(['success'=>$code<400,'data'=>$code<400?$data:null,'error'=>$code>=400?['message'=>$data]:null],JSON_THROW_ON_ERROR);exit;}
function fail(string $message,int $code=400): never {respond($message,$code);}
function body(): array {$raw=file_get_contents('php://input');if(strlen($raw)>1048576)fail('Payload too large',413);$v=json_decode($raw,true);if(!is_array($v))fail('Invalid JSON');return $v;}
function id(): string {return bin2hex(random_bytes(16));}
function tx(callable $fn){db()->beginTransaction();try{$r=$fn();db()->commit();return $r;}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}}
function requirePost():void{if($_SERVER['REQUEST_METHOD']!=='POST')fail('Method not allowed',405);}
function sessionStart():void{session_set_cookie_params(['httponly'=>true,'secure'=>envv('APP_ENV')!=='development','samesite'=>'Strict','path'=>'/']);session_start();if(isset($_SESSION['last'])&&time()-$_SESSION['last']>1800){session_unset();session_regenerate_id(true);}$_SESSION['last']=time();$_SESSION['csrf']??=id();}
function csrf():void{if(!hash_equals($_SESSION['csrf']??'',$_SERVER['HTTP_X_CSRF_TOKEN']??''))fail('Invalid CSRF token',403);}
function patient():string{if(empty($_SESSION['patient']))fail('Sign in required',401);$p=one('SELECT mobile FROM patients WHERE id=?',[$_SESSION['patient']]);if(!$p||$p['mobile']!==($_SESSION['mobile']??null)){session_unset();fail('Sign in again',401);}return $_SESSION['patient'];}
function admin():string{if(empty($_SESSION['admin']))fail('Admin sign in required',401);return $_SESSION['admin'];}
function device():void{$key=envv('SYNC_API_KEY');if(strlen($key)<32||!hash_equals('Bearer '.$key,$_SERVER['HTTP_AUTHORIZATION']??''))fail('Unauthorized device',401);}
function rate(string $scope):void{$key=hash('sha256',$scope.($_SERVER['REMOTE_ADDR']??''));q('INSERT INTO auth_limits(bucket,attempts) VALUES (?,1) ON DUPLICATE KEY UPDATE attempts=IF(window_start < UTC_TIMESTAMP()-INTERVAL 15 MINUTE,1,attempts+1),window_start=IF(window_start < UTC_TIMESTAMP()-INTERVAL 15 MINUTE,UTC_TIMESTAMP(),window_start)',[$key]);if(one('SELECT attempts FROM auth_limits WHERE bucket=?',[$key])['attempts']>15)fail('Try again later',429);}
function enqueue(string $kind,array $payload):void{q('INSERT INTO outbox(event_id,kind,payload) VALUES (?,?,?)',[id(),$kind,json_encode($payload,JSON_THROW_ON_ERROR)]);}
function cleanPatient(array $p):array{return array_merge(json_decode($p['details'],true)?:[],['id'=>$p['id'],'name'=>$p['name'],'mobile'=>$p['mobile'],'registration'=>$p['registration']]);}
function cleanDoctor(array $d):array{return array_merge(['off'=>[],'visible'=>true],json_decode($d['details'],true)?:[],['id'=>$d['id'],'name'=>$d['name'],'fee'=>$d['fee_paise']/100,'active'=>(bool)$d['active']]);}
function cleanAppointment(array $a):array{return ['id'=>$a['id'],'patient'=>$a['patient_id'],'doctor'=>$a['doctor_id'],'date'=>$a['visit_date'],'amount'=>$a['amount_paise']/100,'status'=>match($a['status']){'CONFIRMED'=>'Confirmed','COMPLETED'=>'Completed','CANCELLED'=>'Cancelled','CANCELLATION_REQUESTED'=>'Cancellation Requested','PAYMENT_PENDING'=>'Payment Pending',default=>'Pending Clinic Verification'},'payment'=>match($a['payment_status']){'PAID'=>'Paid','NOT_REQUIRED'=>'Not Required',default=>'Pending'},'token'=>$a['token'],'clinicId'=>$a['clinic_id'],'paymentId'=>$a['payment_id'],'followupOf'=>$a['followup_of'],'sync'=>$a['clinic_id']?'Synced':'Pending','method'=>$a['amount_paise']?'Online':'Free follow-up','source'=>'Online','createdAt'=>$a['created_at']];}
set_exception_handler(function(Throwable $e){error_log('Request failed: '.get_class($e));respond('Unexpected server error',500);});
