<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
header('Cache-Control: no-store');
$prefix='../';
$title='My appointments';
$area='patient';
require_once __DIR__.'/../../private/models/ClinicAppointment.php';
$clinicAppointments=patientClinicAppointments($patient['id']);
$appointments=patientAppointments($patient['id'],$_GET['status']??'');
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><form method="get"><label>Status <select name="status"><option value="">All</option><?php foreach(['CONFIRMED','AWAITING_SYNC','PAYMENT_PENDING','CANCELLATION_REQUESTED','CANCELLED','COMPLETED'] as $s): ?><option <?= ($_GET['status']??'')===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></label><button class="btn secondary">Filter</button></form><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section>
<?php if($clinicAppointments&&empty($_GET['status'])): ?>
<section class="portal-card"><h2>Clinic appointment history</h2><div class="appointment-list">
<?php foreach($clinicAppointments as $a): ?><article class="appointment-list-item"><div class="portal-card-heading"><span class="portal-label">Clinic appointment</span></div><h3><?= e($a['doctor_name']) ?></h3><p><?= e(portalDate($a['visit_date'])) ?></p><div class="appointment-list-meta"><div><span>Token</span><strong><?= e($a['token']) ?></strong></div><div><span>Payment details</span><small>Not linked to a web payment</small></div></div></article><?php endforeach; ?>
</div></section>
<?php endif; include __DIR__.'/../../private/views/workspace-end.php'; ?>


