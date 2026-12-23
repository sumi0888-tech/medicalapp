<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$prefix='../';
$title='Visit history';
$area='patient';
$appointments=patientAppointments($patient['id'],'COMPLETED');
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
