<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';$title='Payments';$area='admin';
$appointments=adminAppointments($_GET['date']??'','',true);
$transactions=q("SELECT t.*,a.id AS booking FROM payment_transactions t JOIN appointments a ON a.internal_id=t.appointment_internal_id ORDER BY t.id DESC LIMIT 250")->fetchAll();
$clinicBills=q("SELECT c.*,a.id AS booking,COALESCE(a.online_payment_mode,c.online_payment_mode) AS exact_mode FROM clinic_payment_records c LEFT JOIN appointments a ON a.internal_id=c.appointment_internal_id ORDER BY c.billed_at DESC,c.id DESC LIMIT 250")->fetchAll();
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<section class="card"><h2>Website bookings</h2><?php include __DIR__.'/../../private/views/appointment-table.php'; ?></section>
<section class="card"><h2>Online transactions</h2><div style="overflow-x:auto"><table class="table"><thead><tr><th>Booking</th><th>Order ID</th><th>Payment reference</th><th>Mode</th><th>Amount</th><th>Status</th><th>Fee</th><th>Tax</th><th>Bank reference</th><th>Refund</th><th>Payment time (UTC)</th></tr></thead><tbody>
<?php foreach($transactions as $t): ?><tr><td><?= e($t['booking']) ?></td><td><?= e($t['razorpay_order_id']) ?></td><td><?= e($t['razorpay_payment_id']) ?></td><td><?= e($t['online_payment_mode']??'—') ?></td><td><?= rupees($t['amount_paise']) ?></td><td><?= e($t['payment_status']) ?></td><td><?= $t['gateway_fee_paise']===null?'—':rupees($t['gateway_fee_paise']) ?></td><td><?= $t['tax_paise']===null?'—':rupees($t['tax_paise']) ?></td><td><?= e($t['bank_reference']??'—') ?></td><td><?= $t['refund_amount_paise']===null?'—':rupees($t['refund_amount_paise']) ?></td><td><?= e($t['payment_at']??'—') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if(!$transactions): ?><p>No verified gateway transactions recorded yet.</p><?php endif; ?></section>
<section class="card"><h2>Clinic payment history</h2><div style="overflow-x:auto"><table class="table"><thead><tr><th>Bill / Year</th><th>Clinic registration</th><th>Booking</th><th>Amount paid</th><th>Payment mode</th><th>Online method</th><th>Status</th><th>Billing time (clinic)</th></tr></thead><tbody>
<?php foreach($clinicBills as $t): ?><tr><td><?= e($t['clinic_bill_no'].' / '.$t['financial_year']) ?></td><td><?= e($t['clinic_patient_id']??'—') ?></td><td><?= e($t['booking']??'—') ?></td><td><?= $t['amount_paid_paise']===null?'—':rupees($t['amount_paid_paise']) ?></td><td><?= e($t['payment_mode']??'—') ?></td><td><?= e($t['exact_mode']??'—') ?></td><td><?= e($t['bill_status']??'—') ?></td><td><?= e($t['billed_at']??'—') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if(!$clinicBills): ?><p>No clinic payment history synced yet.</p><?php endif; ?></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
