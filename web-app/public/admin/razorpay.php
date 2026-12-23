<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
require_once __DIR__.'/../../private/models/PaymentSettings.php';
$settings=paymentSettings();
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf();
    try {
        $mode=$_POST['mode']??'test';
        if(!in_array($mode,['test','live'],true))throw new RuntimeException('Invalid payment mode');
        foreach(['test','live'] as $type){
            foreach(['RAZORPAY_KEY_ID','RAZORPAY_KEY_SECRET','RAZORPAY_WEBHOOK_SECRET'] as $key){
                $value=trim($_POST[$type][$key]??'');
                if($value!=='')$settings[$type][$key]=$value;
            }
            $id=$settings[$type]['RAZORPAY_KEY_ID']??'';
            if($id!==''&&!str_starts_with($id,'rzp_'.$type.'_'))throw new RuntimeException('Key ID does not match '.$type.' mode.');
        }
        if(($settings['mode']??'test')!==$mode && one("SELECT COUNT(*) AS n FROM appointments WHERE status='PAYMENT_PENDING'")['n']>0)throw new RuntimeException('Resolve pending payments before changing gateway mode.');
        $settings['mode']=$mode;
        savePaymentSettings($settings);
        q('INSERT INTO audit_log(actor,action,object_id) VALUES (?,?,?)',[$_SESSION['admin'],'payment.settings.update','razorpay']);
        $_SESSION['flash']='Payment settings saved.';
    } catch(Throwable $error) { $_SESSION['flash']=$error->getMessage(); }
    header('Location: razorpay.php');exit;
}
$prefix='../';$title='Razorpay configuration';$area='admin';include __DIR__.'/../../private/views/header.php';include __DIR__.'/../../private/views/sidebar.php';
?>
<section class="card"><form method="post"><input type="hidden" name="_csrf" value="<?= e($_SESSION['csrf']) ?>">
<label>Active mode <select name="mode"><option value="test" <?= ($settings['mode']??'test')==='test'?'selected':'' ?>>Test</option><option value="live" <?= ($settings['mode']??'')==='live'?'selected':'' ?>>Live</option></select></label>
<?php foreach(['test','live'] as $type): ?><h2><?= e(ucfirst($type)) ?> credentials</h2><?php foreach(['RAZORPAY_KEY_ID'=>'Key ID','RAZORPAY_KEY_SECRET'=>'Key secret','RAZORPAY_WEBHOOK_SECRET'=>'Webhook secret'] as $key=>$label): ?><div class="field"><label><?= e($label) ?><input type="<?= $key==='RAZORPAY_KEY_ID'?'text':'password' ?>" name="<?= e($type) ?>[<?= e($key) ?>]" placeholder="<?= !empty($settings[$type][$key])?'Configured — leave blank to retain':'Not configured' ?>" autocomplete="off"></label></div><?php endforeach; endforeach; ?>
<p>Credentials are encrypted in MySQL. Server environment variables override database values when set. Do not switch modes with pending payments.</p><button class="btn">Save payment configuration</button></form></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
