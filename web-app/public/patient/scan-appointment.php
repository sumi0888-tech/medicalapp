<?php
require __DIR__.'/../includes/common.php';
require_once __DIR__.'/../../private/models/PatientQR.php';
require_once __DIR__.'/../../private/models/ClinicAppointment.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf();
    $raw=$_POST['qr']??'';
    $p=is_string($raw)?lookupQR($raw):null;
    if(!$p){rate('qr-login-invalid');unset($_SESSION['qr_view']);http_response_code(401);exit('QR unavailable. Contact the clinic.');}
    rate('qr-login-'.$p['id']);
    // This passwordless QR session is deliberately read-only. It does not set
    // the normal patient login, so booking, payments and receipts remain protected.
    session_regenerate_id(true);
    $_SESSION['qr_view']=['patient'=>$p['id'],'key'=>$p['qr_key'],'expires'=>time()+900];
    header('Location: scan-appointment.php?view=1',true,303);exit;
}
$session=$_SESSION['qr_view']??[];
$viewer=null;
if(isset($_GET['view'])&&($session['expires']??0)>time()){
    $viewer=one('SELECT id FROM patients WHERE id=? AND qr_key=?',[$session['patient']??'', $session['key']??'']);
}
if(isset($_GET['view'])&&!$viewer){unset($_SESSION['qr_view']);http_response_code(401);exit('QR session expired. Please scan your QR again.');}
$web=$viewer?patientAppointments($viewer['id']):[];
$clinic=$viewer?patientClinicAppointments($viewer['id']):[];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Anuj Nursing Home | Appointments</title><link rel="stylesheet" href="../css/patient-qr.css"></head><body>
<main><header><span class="cross">+</span><div><strong>ANUJ NURSING HOME</strong><small>Patient appointments</small></div></header>
<?php if(!$viewer): ?>
<section><h1>Opening appointments…</h1><p id="message">Please wait while we verify your QR.</p>
<form id="qr-form" action="scan-appointment.php" method="post"><input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="qr" id="qr-token"></form>
<script src="../js/patient-qr.js" defer></script>
<noscript><p>Enable JavaScript or use the patient login page.</p></noscript>
</section>
<?php else: ?>
<h1>My appointments</h1>
<?php foreach($web as $a): ?><section class="appointment"><div><small><?= e(status($a)) ?></small><h2><?= e($a['doctor_name']) ?></h2><p><?= e(portalDate($a['visit_date'])) ?></p></div><div class="token"><small>Token</small><strong><?= e($a['token']??'—') ?></strong></div></section><?php endforeach; ?>
<?php foreach($clinic as $a): ?><section class="appointment"><div><small>Clinic appointment</small><h2><?= e($a['doctor_name']) ?></h2><p><?= e(portalDate($a['visit_date'])) ?></p></div><div class="token"><small>Token</small><strong><?= e($a['token']) ?></strong></div></section><?php endforeach; ?>
<?php if(!$web&&!$clinic): ?><section><p>No appointments found.</p></section><?php endif; ?>
<p><a href="login.php">Sign in to book an appointment or view payment details</a></p>
<?php endif; ?></main></body></html>
