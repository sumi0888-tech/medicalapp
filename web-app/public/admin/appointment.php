<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Appointment details';
$area='admin';
$a=one('SELECT a.*, d.name AS doctor_name,p.name AS patient_name FROM appointments a JOIN doctors d ON d.id=a.doctor_id JOIN patients p ON p.id=a.patient_id WHERE a.id=?',[$_GET['id']??'']);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><?php if($a): ?><h2><?= e($a['patient_name']) ?></h2><p>Doctor: <?= e($a['doctor_name']) ?></p><p>Date: <?= e($a['visit_date']) ?></p><p>Status: <?= e(status($a)) ?></p><p>Clinic token: <?= e($a['token']??'Pending') ?></p><p>Payment: <?= e(cleanAppointment($a)['payment']) ?> — <?= rupees($a['amount_paise']) ?></p><?php else: ?><p>Not found.</p><?php endif; ?></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
