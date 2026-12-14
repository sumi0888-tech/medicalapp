<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$prefix='../';
$title='Payment';
$area='patient';
$a=one("SELECT * FROM appointments WHERE id=? AND patient_id=? AND status='PAYMENT_PENDING'",[$_GET['id']??'',$patient['id']]);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><?php if(!$a): ?><p>Booking is not payable.</p><?php else: ?><h2><?= rupees($a['amount_paise']) ?></h2>
<?php if(envv('APP_ENV')==='development'&&!envv('RAZORPAY_KEY_ID')): formStart('test-payment'); ?><input type="hidden" name="id" value="<?= e($a['id']) ?>"><button class="btn">Complete synthetic test payment</button></form>
<?php else: ?><button class="btn" id="pay">Pay securely</button><p id="payment-error" role="alert"></p>
<script src="../js/jquery.min.js"></script><script src="https://checkout.razorpay.com/v1/checkout.js"></script><script>
const csrf=<?= json_encode($_SESSION['csrf'],JSON_HEX_TAG) ?>, booking=<?= json_encode($a['id'],JSON_HEX_TAG) ?>;
async function request(op, data) {
 const result=await $.ajax({url:'../api/v1/index.php?op='+op,method:'POST',contentType:'application/json',headers:{'X-CSRF-Token':csrf},data:JSON.stringify(data)});
 if(!result.success)throw new Error(result.error.message);return result.data;
}
document.getElementById('pay').onclick=async function(){this.disabled=true;try{const order=await request('payment-order',{id:booking});new Razorpay({...order,name:'Anuj Nursing Home',handler:async response=>{try{await request('payment-verify',response);location.href='appointment.php?id='+encodeURIComponent(booking)}catch(e){document.getElementById('payment-error').textContent=e.message}},modal:{ondismiss:()=>{document.getElementById('pay').disabled=false}}}).open()}catch(e){document.getElementById('payment-error').textContent=e.message;this.disabled=false}};
</script><?php endif; endif; ?></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
