<?php
require __DIR__.'/../../../private/bootstrap.php';
requirePost();$raw=file_get_contents('php://input');$secret=envv('RAZORPAY_WEBHOOK_SECRET');if(!$secret||!hash_equals(hash_hmac('sha256',$raw,$secret),$_SERVER['HTTP_X_RAZORPAY_SIGNATURE']??''))fail('Invalid webhook signature',403);
$v=json_decode($raw,true);if(($v['event']??'')==='payment.captured'){$p=$v['payload']['payment']['entity']??[];recordCaptured($p['order_id']??'',$p['id']??'');}
respond(true);
