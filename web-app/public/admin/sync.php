<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Clinic synchronization';
$area='admin';
$events=q('SELECT event_id,kind,created_at,acked_at FROM outbox ORDER BY id DESC LIMIT 200')->fetchAll();
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><table class="table"><thead><tr><th>Event</th><th>Kind</th><th>Created UTC</th><th>Result</th></tr></thead><tbody><?php foreach($events as $r): ?><tr><td><?= e($r['event_id']) ?></td><td><?= e($r['kind']) ?></td><td><?= e($r['created_at']) ?></td><td><?= e($r['acked_at']??'Pending — router retries automatically') ?></td></tr><?php endforeach; ?></tbody></table></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
