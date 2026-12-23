<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Dashboard';
$area='admin';
$today=date('Y-m-d');
$tomorrow=date('Y-m-d',strtotime('+1 day'));
$appointments=adminAppointments($today);
$tomorrowAppointments=adminAppointments($tomorrow);
$pending=one("SELECT COUNT(*) AS total FROM appointments WHERE status='AWAITING_SYNC'")['total'];
$health=q('SELECT * FROM router_health')->fetchAll();
$tokens=q('SELECT r.*,d.name FROM running_tokens r JOIN doctors d ON d.id=r.doctor_id WHERE visit_date=?',[$today])->fetchAll();
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<div class="metrics"><div class="metric-card"><span>Today</span><strong><?= count($appointments) ?></strong></div><div class="metric-card"><span>Tomorrow</span><strong><?= count($tomorrowAppointments) ?></strong></div><div class="metric-card"><span>Pending clinic sync</span><strong><?= e($pending) ?></strong></div></div>
<section class="card"><h2>Router health</h2><?php foreach($health as $h): ?><p><?= e($h['device_id']) ?> — last seen <?= e($h['last_seen']) ?> UTC</p><?php endforeach; ?><?php if(!$health): ?>No heartbeat received.<?php endif; ?><h2>Running tokens today</h2><?php foreach($tokens as $t): ?><p><?= e($t['name']) ?>: <?= e($t['token']) ?> (<?= e($t['updated_at']) ?> UTC)</p><?php endforeach; ?><p>Tomorrow's queue starts at the clinic when its session opens.</p></section>
<section class="card"><h2>Today's appointments</h2><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
