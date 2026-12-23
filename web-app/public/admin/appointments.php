<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Appointments';
$area='admin';
$appointments=adminAppointments($_GET['date']??'',$_GET['status']??'');
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><form method="get"><label>Date<input type="date" name="date" value="<?= e($_GET['date']??'') ?>"></label><label>Status<select name="status"><option value="">All</option><?php foreach(['CLINIC_RECORDED','AWAITING_SYNC','CONFIRMED','PAYMENT_PENDING','CANCELLED','CANCELLATION_REQUESTED','COMPLETED'] as $s): ?><option <?= ($_GET['status']??'')===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></label><button class="btn secondary">Filter</button></form><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>

