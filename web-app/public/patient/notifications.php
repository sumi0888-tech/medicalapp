<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$appointments=patientAppointments($patient['id']);
$prefix='../';$title='Appointment updates';$area='patient';
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<section class="card"><p>Current appointment updates (not an SMS delivery history).</p><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
