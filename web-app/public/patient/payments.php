<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$prefix='../';
$title='Payments';
$area='patient';
$appointments=patientAppointments($patient['id'],'',true);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
