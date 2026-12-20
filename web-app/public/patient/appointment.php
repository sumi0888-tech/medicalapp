<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$prefix='../';$title='Appointment details';$area='patient';
$a=patientAppointment($_GET['id']??'',$patient['id']);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<?php if(!$a): ?><div class="card empty-state">Appointment not found.<br><a class="text-link" href="appointments.php">Back to appointments</a></div>
<?php else:
$queue=one('SELECT token,updated_at FROM running_tokens WHERE doctor_id=? AND visit_date=?',[$a['doctor_id'],$a['visit_date']]);
$payment=cleanAppointment($a)['payment'];
$isClinic=$a['appointment_source']==='CLINIC';
$payable=!$isClinic&&$a['status']==='PAYMENT_PENDING';
?>
<div class="patient-detail-layout">
  <section class="portal-card appointment-hero">
    <div class="portal-card-heading"><span class="portal-label"><?= $isClinic?'Clinic appointment':'Booking '.e($a['id']) ?></span><span class="badge <?= e(portalStatusTone($a['status'])) ?>"><?= e(status($a)) ?></span></div>
    <div class="doctor-heading"><span class="doctor-emblem" aria-hidden="true">✚</span><div><span class="portal-label">Consulting doctor</span><h2><?= e($a['doctor_name']) ?></h2></div></div>
    <div class="visit-date"><span aria-hidden="true">▣</span><div><span class="portal-label">Appointment date</span><strong><?= e(portalDate($a['visit_date'])) ?></strong></div></div>
    <dl class="portal-facts"><div><dt>Patient</dt><dd><?= e($patient['name']) ?></dd></div><div><dt>Registration no.</dt><dd><?= e($patient['registration']??'Pending') ?></dd></div></dl>
  </section>
  <section class="portal-card token-card">
    <div class="portal-card-heading"><h2>Clinic queue</h2><a class="portal-link" href="appointment.php?id=<?= e($a['id']) ?>">Refresh ↻</a></div>
    <div class="queue-grid">
      <div class="queue-number assigned"><span>Your token</span><strong><?= e($a['token']??'—') ?></strong><small><?= $a['token']===null?'Awaiting clinic confirmation':'Assigned by clinic' ?></small></div>
      <div class="queue-number"><span>Current token</span><strong><?= e($queue['token']??'—') ?></strong><small><?= $queue?'At the clinic':'Not available' ?></small></div>
    </div>
    <?php if($queue): ?><p class="queue-update">Updated <?= e(portalQueueTime($queue['updated_at'])) ?> IST</p><?php endif; ?>
    <?php if($a['token']&&in_array($a['status'],['CONFIRMED','COMPLETED'],true)): ?><a class="btn secondary portal-full-action" href="slip.php?id=<?= e($a['id']) ?>">Appointment slip</a><?php endif; ?>
  </section>
  <section class="portal-card payment-card">
    <div class="portal-card-heading"><h2>Payment details</h2><span class="badge <?= e(portalStatusTone($a['payment_status'])) ?>"><?= e($payment) ?></span></div>
    <div class="payment-total"><span><?= $isClinic?'Recorded clinic payment':($a['amount_paise']>0?'Consultation fee':'Free follow-up') ?></span><strong><?= $a['amount_paise']===null?'Not recorded':rupees($a['amount_paise']) ?></strong></div>
    <?php if($a['payment_id']): ?><dl class="portal-facts single"><div><dt>Payment reference</dt><dd class="reference-value"><?= e($a['payment_id']) ?></dd></div></dl><?php endif; ?>
    <?php if($payable): ?><a class="btn portal-primary portal-full-action" href="payment.php?id=<?= e($a['id']) ?>">Pay <?= rupees($a['amount_paise']) ?></a>
    <?php elseif(!$isClinic&&in_array($a['payment_status'],['PAID','NOT_REQUIRED','REFUND_PENDING','REFUNDED'],true)): ?><a class="btn portal-primary portal-full-action" href="receipt.php?id=<?= e($a['id']) ?>">View receipt</a><?php endif; ?>
  </section>
  <div class="appointment-bottom"><a class="portal-link" href="appointments.php">← All appointments</a><?php if(!$isClinic&&in_array($a['status'],['CONFIRMED','AWAITING_SYNC'],true)): formStart('cancel'); ?><input type="hidden" name="id" value="<?= e($a['id']) ?>"><button class="btn secondary">Request cancellation</button></form><?php endif; ?></div>
</div>
<?php endif; include __DIR__.'/../../private/views/workspace-end.php'; ?>

