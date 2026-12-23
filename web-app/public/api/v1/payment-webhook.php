<?php
require __DIR__.'/../../../private/bootstrap.php';
requirePost();$raw=file_get_contents('php://input');$secret=envv('RAZORPAY_WEBHOOK_SECRET');if(!$secret||!hash_equals(hash_hmac('sha256',$raw,$secret),$_SERVER['HTTP_X_RAZORPAY_SIGNATURE']??''))fail('Invalid webhook signature',403);
$v=json_decode($raw,true);if(($v['event']??'')==='payment.captured'){$p=$v['payload']['payment']['entity']??[];recordCaptured($p['order_id']??'',$p['id']??'');}
if(in_array($v['event']??'',['payment.authorized','payment.failed'],true)){
    $p=$v['payload']['payment']['entity']??[];
    if(is_string($p['id']??null)&&$p['id']!=='')refreshGatewayTransaction($p['id']);
}
if(($v['event']??'')==='refund.processed'){
    $p=$v['payload']['refund']['entity']??[];
    if(is_string($p['payment_id']??null)&&$p['payment_id']!=='')refreshGatewayTransaction($p['payment_id']);
}
respond(true);

