<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Payments';
$area='admin';
$appointments=adminAppointments($_GET['date']??'','',true);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
