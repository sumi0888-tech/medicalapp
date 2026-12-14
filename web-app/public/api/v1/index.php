<?php
// Plain PHP API dispatcher. Each operation has its own file under private/actions.
require __DIR__.'/../../../private/bootstrap.php';
sessionStart();
define('PORTAL_WEB_FORM', true);
$op = $_GET['op'] ?? 'state';
if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf();
$operations = ['state', 'login', 'admin-login', 'logout', 'otp-request', 'signup', 'admin-setting', 'book', 'payment-order', 'payment-verify', 'test-payment', 'cancel'];
if (!in_array($op, $operations, true)) fail('Unknown operation', 404);
if ($op !== 'state') { requirePost(); $v = body(); }
require __DIR__.'/../../../private/actions/'.$op.'.php';
