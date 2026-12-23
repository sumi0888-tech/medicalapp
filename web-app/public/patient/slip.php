<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$a=patientAppointment($_GET['id']??'',$patient['id']);
$prefix='../';$title='Appointment slip';$area='patient';
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<?php if(!$a||!$a['token']||!in_array($a['status'],['CONFIRMED','COMPLETED'],true)): ?>
<div class="card empty-state">Official clinic token is not available.</div>
<?php else: ?>
<article class="receipt portal-receipt">
<header class="receipt-brand"><img class="receipt-logo" src="<?= e($prefix) ?>images/logo.webp?v=originalred1" width="56" height="56" alt=""><div><strong>ANUJ NURSING HOME</strong><span>Pilibhit, Uttar Pradesh</span></div></header>
<div class="receipt-title"><div><h2>Appointment slip</h2><span class="portal-label">Booking <?= e($a['id']) ?></span></div><span class="badge success"><?= e(status($a)) ?></span></div>
<div class="queue-number assigned"><span>Your clinic token</span><strong><?= e($a['token']) ?></strong><small>Assigned by clinic</small></div>
<dl class="receipt-fields"><div><dt>Patient</dt><dd><?= e($patient['name']) ?></dd></div><div><dt>Registration no.</dt><dd><?= e($patient['registration']??'Pending') ?></dd></div><div><dt>Doctor</dt><dd><?= e($a['doctor_name']) ?></dd></div><div><dt>Appointment date</dt><dd><?= e(portalDate($a['visit_date'])) ?></dd></div></dl>
<?php if(envv('APP_ENV')==='development'): ?><p class="notice">Development — mock clinic token.</p><?php endif; ?>
</article><div class="receipt-actions print-hide"><button class="btn portal-primary" onclick="window.print()">Save as PDF / print slip</button><a class="portal-link" href="appointment.php?id=<?= e($a['id']) ?>">← Back to appointment</a></div>
<?php endif; include __DIR__.'/../../private/views/workspace-end.php'; ?>
