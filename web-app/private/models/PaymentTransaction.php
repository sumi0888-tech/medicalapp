<?php
// Store only settlement/reconciliation metadata. Never persist raw gateway payloads.
function paymentText($v,int $max): ?string {
    return is_string($v)&&$v!==''&&strlen($v)<=$max&&!preg_match('/[\x00-\x1f\x7f]/',$v)?$v:null;
}
function paymentNumber($v): ?int {
    return is_int($v)&&$v>=0?$v:null;
}
function savePaymentTransaction(array $order,array $p): void {
    $pid=paymentText($p['id']??null,100);
    $status=$p['status']??'';
    if(!$pid||($p['order_id']??null)!==$order['id']||($p['currency']??null)!=='INR'
       ||paymentNumber($p['amount']??null)!==(int)$order['amount_paise']
       ||!in_array($status,['created','authorized','captured','failed','refunded'],true))
        throw new RuntimeException('Invalid gateway payment metadata');
    $exists=one('SELECT razorpay_order_id FROM payment_transactions WHERE razorpay_payment_id=? FOR UPDATE',[$pid]);
    if($exists&&$exists['razorpay_order_id']!==$order['id'])throw new RuntimeException('Conflicting gateway transaction');
    $acq=is_array($p['acquirer_data']??null)?$p['acquirer_data']:[];
    $ref=null;
    foreach(['rrn','upi_transaction_id','bank_transaction_id','auth_code'] as $key){
        if(($ref=paymentText($acq[$key]??null,100))!==null)break;
    }
    $timestamp=paymentNumber($p['created_at']??null);
    $at=$timestamp!==null&&$timestamp>0&&$timestamp<=253402300799?gmdate('Y-m-d H:i:s',$timestamp):null;
    q("INSERT INTO payment_transactions(appointment_internal_id,razorpay_order_id,razorpay_payment_id,online_payment_mode,amount_paise,currency,gateway_fee_paise,tax_paise,bank_reference,payment_status,failure_code,refund_amount_paise,payment_at)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE
        online_payment_mode=COALESCE(online_payment_mode,VALUES(online_payment_mode)),
        gateway_fee_paise=COALESCE(VALUES(gateway_fee_paise),gateway_fee_paise),
        tax_paise=COALESCE(VALUES(tax_paise),tax_paise),bank_reference=COALESCE(VALUES(bank_reference),bank_reference),
        failure_code=IF(VALUES(payment_status)='failed' AND payment_status NOT IN ('captured','refunded'),VALUES(failure_code),failure_code),
        refund_amount_paise=IF(VALUES(refund_amount_paise) IS NULL,refund_amount_paise,GREATEST(COALESCE(refund_amount_paise,0),VALUES(refund_amount_paise))),
        payment_status=CASE WHEN payment_status='refunded' THEN payment_status WHEN payment_status='captured' AND VALUES(payment_status)<>'refunded' THEN payment_status ELSE VALUES(payment_status) END,
        payment_at=COALESCE(payment_at,VALUES(payment_at))",
        [$order['appointment_internal_id'],$order['id'],$pid,paymentText($p['method']??null,32),$p['amount'],'INR',paymentNumber($p['fee']??null),paymentNumber($p['tax']??null),$ref,$status,paymentText($p['error_code']??null,100),paymentNumber($p['amount_refunded']??null),$at]);
}
function refreshGatewayTransaction(string $paymentId): void {
    $p=gateway('payments/'.rawurlencode($paymentId));
    if(($p['id']??null)!==$paymentId)throw new RuntimeException('Payment reference mismatch');
    if(($p['status']??null)==='captured'){recordCaptured($p['order_id']??'',$paymentId);return;}
    tx(function()use($p){
        $o=one('SELECT * FROM payment_orders WHERE id=? FOR UPDATE',[$p['order_id']??'']);
        if(!$o)return; // unrelated provider order
        $a=one('SELECT internal_id FROM appointments WHERE id=? FOR UPDATE',[$o['appointment_id']]);
        if(!$a)return;
        $o['appointment_internal_id']=$a['internal_id'];
        savePaymentTransaction($o,$p);
    });
}
