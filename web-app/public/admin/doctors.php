<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Doctors';
$area='admin';
$doctors=doctors(false);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><table class="table"><thead><tr><th>Doctor</th><th>Fee</th><th>Active</th></tr></thead><tbody><?php foreach($doctors as $d): ?><tr><td><?= e($d['name']) ?></td><td><?= rupees($d['fee_paise']) ?></td><td><?= $d['active']?'Yes':'No' ?></td></tr><?php endforeach; ?></tbody></table><p>Doctor master and schedules are synchronized from the clinic.</p></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
