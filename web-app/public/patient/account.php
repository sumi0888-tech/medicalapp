<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$prefix='../';
$title='My registration';
$area='patient';
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><h2><?= e($patient['name']) ?></h2><p>Registration: <?= e($patient['registration']??'Pending') ?></p><p>Registered mobile: <?= e($patient['mobile']) ?></p><p>Contact the clinic to correct your registered information.</p></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
