<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Configurations';
$area='admin';
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><h2>Database</h2><p>Configure connection in <code>private/config.local.php</code>. Settings are not exposed to the browser.</p><h2>Razorpay</h2><p>Key ID: <?= envv('RAZORPAY_KEY_ID')?'Configured':'Not configured' ?></p><p>Secret: <?= envv('RAZORPAY_KEY_SECRET')?'Configured':'Not configured' ?></p><p><a href="razorpay.php">Manage payment settings</a></p><h2>SMS</h2><p><?= envv('SMS_API_URL')?'Relay configured':'Relay not configured' ?></p></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
