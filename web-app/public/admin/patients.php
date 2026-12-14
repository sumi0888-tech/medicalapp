<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Patients';
$area='admin';
$patients=adminPatients($_GET['search']??'');
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><form method="get"><label>Search<input name="search" value="<?= e($_GET['search']??'') ?>"></label><button class="btn secondary">Search</button></form><table class="table"><thead><tr><th>Registration</th><th>Name</th><th>Mobile</th></tr></thead><tbody><?php foreach($patients as $p): ?><tr><td><?= e($p['registration']??'Pending') ?></td><td><?= e($p['name']) ?></td><td><?= e($p['mobile']) ?></td></tr><?php endforeach; ?></tbody></table><p>Registration and mobile are maintained by the clinic system.</p></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
