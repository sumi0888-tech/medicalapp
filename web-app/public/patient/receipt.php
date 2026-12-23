<?php
require __DIR__.'/../includes/common.php';
require_once __DIR__.'/../../private/views/receipt-pdf.php';
$patient=signedInPatient();
$a=patientAppointment($_GET['id']??'',$patient['id']);
$available=$a&&$a['appointment_source']==='ONLINE'&&in_array($a['payment_status'],['PAID','NOT_REQUIRED','REFUND_PENDING','REFUNDED'],true);
$pdf=null;$rows=[];$test=envv('APP_ENV')==='development';
if($available){
    $payment=cleanAppointment($a)['payment'];
    $rows=[
        ['Patient',(string)$patient['name']],
        ['Registration no.',(string)($patient['registration']??'Pending')],
        ['Booking reference',(string)$a['id']],
        ['Consulting doctor',(string)$a['doctor_name']],
        ['Appointment date',portalDate($a['visit_date'])],
        ['Clinic token',(string)($a['token']??'Pending')],
        ['Payment reference',(string)($a['payment_id']??'Not required')],
    ];
    // Older records do not store which one of multiple orders was captured.
    // Show an order reference only when the booking has exactly one stored order.
    if($a['payment_id']){
        $orders=q('SELECT id FROM payment_orders WHERE appointment_id=? LIMIT 2',[$a['id']])->fetchAll();
        if(count($orders)===1)$rows[]=['Gateway order reference',(string)$orders[0]['id']];
    }
    try{$pdf=receiptPdf($rows,'INR '.number_format((int)$a['amount_paise']/100,2),$payment,$test);}catch(InvalidArgumentException $e){}
}
if(($_GET['format']??'')==='pdf'){
    if(!$available){http_response_code(404);exit('Receipt unavailable.');}
    if($pdf===null){header('Location: receipt.php?id='.rawurlencode($a['id']));exit;}
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="receipt-'.preg_replace('/[^A-Za-z0-9_-]/','',$a['id']).'.pdf"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: '.strlen($pdf));echo $pdf;exit;
}
$prefix='../';$title='Payment receipt';$area='patient';$receiptPage=true;
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<?php if(!$available): ?><div class="card empty-state">Receipt unavailable.</div>
<?php else: ?>
<article class="receipt portal-receipt">
    <header class="receipt-brand"><img class="receipt-logo" src="<?= e($prefix) ?>images/logo.webp?v=originalred1" width="56" height="56" alt=""><div><strong>ANUJ NURSING HOME</strong><span>Pilibhit, Uttar Pradesh</span></div></header>
    <div class="receipt-title"><div><h2><?= $a['amount_paise']?'Payment receipt':'Free follow-up confirmation' ?></h2><span class="portal-label">Booking <?= e($a['id']) ?></span></div><span class="badge <?= e(portalStatusTone($a['payment_status'])) ?>"><?= e($payment) ?></span></div>
    <?php if($test): ?><p class="notice">Development — not a valid clinical or payment document.</p><?php endif; ?>
    <div class="receipt-amount"><span>Recorded consultation amount</span><strong><?= rupees($a['amount_paise']) ?></strong></div>
    <dl class="receipt-fields"><?php foreach($rows as [$label,$value]): ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?></dl>
    <p class="receipt-note">Computer-generated receipt. Retain the booking and payment references. Appointment and token status may be updated separately.</p>
</article>
<div class="receipt-actions print-hide">
    <?php if($pdf!==null): ?><a class="btn portal-primary" href="receipt.php?id=<?= e($a['id']) ?>&amp;format=pdf">Download PDF</a><?php endif; ?>
    <button type="button" class="btn secondary" onclick="window.print()"><?= $pdf===null?'Save as PDF / print':'Print receipt' ?></button>
    <?php if($pdf===null): ?><p class="secure-note">Choose Save as PDF in your browser's print dialog.</p><?php endif; ?>
    <a class="portal-link" href="appointment.php?id=<?= e($a['id']) ?>">← Back to appointment</a>
</div>
<?php endif; include __DIR__.'/../../private/views/workspace-end.php'; ?>

