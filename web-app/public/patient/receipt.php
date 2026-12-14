<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$a=patientAppointment($_GET['id']??'',$patient['id']);
$prefix='../';$title='Payment receipt';$area='patient';
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<?php if(!$a||!in_array($a['payment_status'],['PAID','NOT_REQUIRED','REFUND_PENDING','REFUNDED'],true)): ?><p>Receipt unavailable.</p><?php else: ?>
<article class="receipt card"><h2><?= $a['amount_paise']?'Payment receipt':'Free follow-up confirmation' ?></h2><p>Patient: <?= e($patient['name']) ?></p><p>Registration: <?= e($patient['registration']??'Pending') ?></p><p>Booking: <?= e($a['id']) ?></p><p>Doctor: <?= e($a['doctor_name']) ?></p><p>Appointment date: <?= e($a['visit_date']) ?></p><p>Amount: <?= rupees($a['amount_paise']) ?></p><p>Payment status: <?= e(cleanAppointment($a)['payment']) ?></p><p>Reference: <?= e($a['payment_id']??'Not required') ?></p><p>Token: <?= e($a['token']??'Pending') ?></p><?php if(envv('APP_ENV')==='development'): ?><p>Development — not a valid clinical or payment document.</p><?php endif; ?><button class="btn secondary" onclick="window.print()">Print</button></article>
<?php endif; include __DIR__.'/../../private/views/workspace-end.php'; ?>
