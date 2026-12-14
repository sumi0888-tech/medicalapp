<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$prefix='../';
$title='Appointment details';
$area='patient';
$a=patientAppointment($_GET['id']??'',$patient['id']);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<?php if(!$a): ?><p>Appointment not found.</p><?php else: $queue=one('SELECT * FROM running_tokens WHERE doctor_id=? AND visit_date=?',[$a['doctor_id'],$a['visit_date']]); ?>
<section class="card"><h2><?= e($a['doctor_name']) ?></h2><dl><dt>Booking</dt><dd><?= e($a['id']) ?></dd><dt>Date</dt><dd><?= e($a['visit_date']) ?></dd><dt>Status</dt><dd><?= e(status($a)) ?></dd><dt>Assigned token</dt><dd><?= e($a['token']??'Pending clinic confirmation') ?></dd><dt>Current token</dt><dd><?= e($queue['token']??'Unavailable') ?> <?php if($queue): ?>(updated <?= e($queue['updated_at']) ?> UTC)<?php endif; ?></dd><dt>Amount</dt><dd><?= rupees($a['amount_paise']) ?></dd><dt>Payment status</dt><dd><?= e(cleanAppointment($a)['payment']) ?></dd></dl>
<?php if($a['status']==='PAYMENT_PENDING'): ?><a class="btn" href="payment.php?id=<?= e($a['id']) ?>">Pay / resume payment</a><?php endif; ?>
<?php if(in_array($a['status'],['CONFIRMED','AWAITING_SYNC'],true)): formStart('cancel'); ?><input type="hidden" name="id" value="<?= e($a['id']) ?>"><button class="btn secondary">Request cancellation</button></form><?php endif; ?>
<div class="actions"><?php if(in_array($a['payment_status'],['PAID','NOT_REQUIRED','REFUND_PENDING','REFUNDED'],true)): ?><a class="btn secondary" href="receipt.php?id=<?= e($a['id']) ?>">Receipt</a><?php endif; ?><?php if($a['token']): ?><a class="btn secondary" href="slip.php?id=<?= e($a['id']) ?>">Appointment slip</a><?php endif; ?><a href="appointment.php?id=<?= e($a['id']) ?>">Refresh token and status</a></div></section><?php endif; ?>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
