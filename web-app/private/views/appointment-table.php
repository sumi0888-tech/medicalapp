<?php if(($area??'')==='patient'): ?>
<div class="appointment-list">
<?php foreach($appointments as $a): ?>
<article class="appointment-list-item">
  <div class="portal-card-heading"><span class="portal-label"><?= $a['appointment_source']==='CLINIC'?'Clinic appointment':'Booking '.e($a['id']) ?></span><span class="badge <?= e(portalStatusTone($a['status'])) ?>"><?= e(status($a)) ?></span></div>
  <h3><?= e($a['doctor_name']??$a['doctor_id']) ?></h3>
  <p class="appointment-list-date"><?= e(portalDate($a['visit_date'])) ?></p>
  <div class="appointment-list-meta"><div><span>Your token</span><strong><?= e($a['token']??'—') ?></strong></div><div><span>Payment</span><strong><?= $a['amount_paise']===null?'Not recorded':rupees($a['amount_paise']) ?></strong><small><?= e(cleanAppointment($a)['payment']) ?></small></div><a class="btn secondary" href="appointment.php?id=<?= e($a['id']) ?>">View details</a></div>
</article>
<?php endforeach; ?>
</div><?php if(!$appointments): ?><p class="notice">No appointments found.</p><?php endif; ?>
<?php else: ?>
<table class="table"><thead><tr><th>Booking ID</th><th>Doctor</th><th>Date</th><th>Status</th><th>Token</th><th>Payment</th></tr></thead><tbody>
<?php foreach($appointments as $a): ?><tr><td><a href="appointment.php?id=<?= e($a['id']) ?>"><?= $a['appointment_source']==='CLINIC'?'Clinic · '.e($a['token']):e($a['id']) ?></a></td><td><?= e($a['doctor_name'] ?? $a['doctor_id']) ?></td><td><?= e($a['visit_date']) ?></td><td><?= e(status($a)) ?></td><td><?= e($a['token'] ?? 'Pending') ?></td><td><?= e(cleanAppointment($a)['payment']) ?></td></tr><?php endforeach; ?>
</tbody></table><?php if(!$appointments): ?><p class="notice">No appointments found.</p><?php endif; ?>
<?php endif; ?>

