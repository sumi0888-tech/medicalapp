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
    if(!$p){rate('qr-login-invalid');http_response_code(401);exit('QR unavailable. Contact the clinic.');}
    rate('qr-login-'.$p['id']);
    qrStartSession($p);
    header('Location: appointments.php',true,303);exit;
}
if(isset($_GET['view'])){
    header('Location: appointments.php',true,303);exit;
}
$alreadySignedIn=!empty($_SESSION['patient']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Anuj Nursing Home | Appointments</title><link rel="stylesheet" href="../css/patient-qr.css"></head><body>
<main><header><span class="cross">+</span><div><strong>ANUJ NURSING HOME</strong><small>Patient appointments</small></div></header>
<section><h1>Opening appointments…</h1><p id="message">Please wait while we verify your QR.</p>
<form id="qr-form" data-already-signed-in="<?= $alreadySignedIn?'1':'0' ?>" action="scan-appointment.php" method="post"><input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="qr" id="qr-token"></form>
<script src="../js/patient-qr.js" defer></script>
<noscript><p>Enable JavaScript or use the patient login page.</p></noscript>
</section>
</main></body></html>
