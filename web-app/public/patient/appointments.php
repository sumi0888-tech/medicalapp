<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
header('Cache-Control: no-store');
$prefix='../';
$title='My appointments';
$area='patient';
$appointments=patientAppointments($patient['id'],$_GET['status']??'');
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><form method="get"><label>Status <select name="status"><option value="">All</option><?php foreach(['CLINIC_RECORDED','CONFIRMED','AWAITING_SYNC','PAYMENT_PENDING','CANCELLATION_REQUESTED','CANCELLED','COMPLETED'] as $s): ?><option <?= ($_GET['status']??'')===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></label><button class="btn secondary">Filter</button></form><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
