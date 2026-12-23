<?php
require __DIR__.'/../includes/common.php';
 $patient=signedInPatient();
 $prefix='../';
$title='Overview';
$area='patient';
$appointments=array_slice(patientAppointments($patient['id']),0,5);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<div class="welcome-panel"><div><h2>Welcome, <?= e($patient['name']) ?></h2><p>Book your next consultation and follow your clinic token.</p></div><a class="btn" href="book-appointment.php">Book appointment</a></div>
<section class="card"><h2>Recent appointments</h2><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section><section class="card"><h2>My registration</h2><p><?= e($patient['registration']??'Pending clinic registration') ?></p><p><?= e($patient['mobile']) ?> (clinic maintained)</p></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
