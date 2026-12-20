<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();$prefix='../';$title='Complete payment';$area='patient';
$a=patientAppointment($_GET['id']??'',$patient['id']);
if($a&&($a['appointment_source']!=='ONLINE'||$a['status']!=='PAYMENT_PENDING')){header('Location: appointment.php?id='.rawurlencode($a['id']));exit;}
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<?php if(!$a): ?><div class="card empty-state">Booking is not payable.<br><a class="text-link" href="appointments.php">Back to appointments</a></div>
<?php else: ?>
<div class="portal-checkout">
  <section class="portal-card checkout-summary">
    <div class="portal-card-heading"><h2>Booking summary</h2><span class="badge warning">Payment pending</span></div>
    <div class="doctor-heading"><span class="doctor-emblem" aria-hidden="true">✚</span><div><span class="portal-label">Consulting doctor</span><h2><?= e($a['doctor_name']) ?></h2></div></div>
    <dl class="portal-facts checkout-facts"><div><dt>Appointment date</dt><dd><?= e(portalDate($a['visit_date'])) ?></dd></div><div><dt>Booking reference</dt><dd class="reference-value"><?= e($a['id']) ?></dd></div><div><dt>Patient</dt><dd><?= e($patient['name']) ?></dd></div><div><dt>Registration no.</dt><dd><?= e($patient['registration']??'Pending') ?></dd></div></dl>
  </section>
  <section class="portal-card checkout-payment">
    <h2>Payment summary</h2>
    <dl class="portal-facts charge-list"><div><dt>Consultation fee</dt><dd><?= rupees($a['amount_paise']) ?></dd></div></dl>
    <div class="payment-total"><span>Total payable</span><strong><?= rupees($a['amount_paise']) ?></strong></div>
    <?php if(envv('APP_ENV')==='development'&&!envv('RAZORPAY_KEY_ID')): formStart('test-payment'); ?><input type="hidden" name="id" value="<?= e($a['id']) ?>"><button class="btn portal-primary portal-full-action">Complete synthetic test payment</button></form>
    <?php else: ?>
    <?php if(str_starts_with(envv('RAZORPAY_KEY_ID'),'rzp_test_')): ?><p class="notice">Test mode — no real charge.</p><?php endif; ?>
    <button class="btn portal-primary portal-full-action" id="pay">Pay <?= rupees($a['amount_paise']) ?> securely</button>
    <p id="payment-error" class="payment-feedback" role="alert" aria-live="polite"></p>
    <p class="secure-note">Secure checkout by Razorpay</p>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script><script>
    const csrf=<?= json_encode($_SESSION['csrf'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>, booking=<?= json_encode($a['id'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
    const pay=document.getElementById('pay'), feedback=document.getElementById('payment-error'), original=pay.textContent;
    let verifying=false;
    async function request(op,data){
      const response=await fetch('../api/v1/index.php?op='+op,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(data)});
      const result=await response.json().catch(()=>null);
      if(!response.ok||!result?.success)throw new Error(result?.error?.message||'Payment request failed. Please try again.');
      return result.data;
    }
    function restore(message=''){feedback.textContent=message;pay.disabled=false;pay.textContent=original;}
    pay.onclick=async function(){
      pay.disabled=true;pay.textContent='Opening checkout…';feedback.textContent='';
      try{
        const order=await request('payment-order',{id:booking});
        if(order.booking_reference!==booking||!order.order_id)throw new Error('Booking reference could not be confirmed.');
        if(typeof Razorpay!=='function')throw new Error('Payment checkout could not load. Please try again.');
        const checkout=new Razorpay({key:order.key,order_id:order.order_id,amount:order.amount,currency:order.currency,name:'Anuj Nursing Home',description:'Booking '+booking,theme:{color:'#087f7a'},handler:async response=>{
          verifying=true;pay.textContent='Verifying payment…';
          try{await request('payment-verify',{...response,booking_reference:booking});location.href='appointment.php?id='+encodeURIComponent(booking);}
          catch(e){feedback.textContent='Payment verification is pending. Check your appointment before paying again.';pay.textContent='Check appointment status';pay.disabled=false;pay.onclick=()=>{location.href='appointment.php?id='+encodeURIComponent(booking)};}
        },modal:{ondismiss:()=>{if(!verifying)restore();}}});
        checkout.on('payment.failed',()=>{if(!verifying)feedback.textContent='Payment unsuccessful. You can retry or close checkout.';});
        checkout.open();
      }catch(e){restore(e.message);}
    };
    </script>
    <?php endif; ?>
  </section>
  <a class="portal-link checkout-back" href="appointment.php?id=<?= e($a['id']) ?>">← Back to appointment</a>
</div>
<?php endif; include __DIR__.'/../../private/views/workspace-end.php'; ?>

