<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$a=patientAppointment($_GET['id']??'',$patient['id']);
$prefix='../';$title='Appointment slip';$area='patient';
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<section class="card"><?php if(!$a||!$a['token']||!in_array($a['status'],['CONFIRMED','COMPLETED'],true)): ?><p>Official clinic token is not available.</p><?php else: ?><h2>Token <?= e($a['token']) ?></h2><p><?= e($patient['name']) ?> · <?= e($patient['registration']??'Pending') ?></p><p><?= e($a['doctor_name']) ?> · <?= e($a['visit_date']) ?></p><p>Booking <?= e($a['id']) ?></p><?php if(envv('APP_ENV')==='development'): ?><p>Development — mock clinic token.</p><?php endif; ?><button class="btn secondary" onclick="window.print()">Print slip</button><?php endif; ?></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
