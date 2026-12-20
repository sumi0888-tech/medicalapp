<?php
// Runs only against the CI upgrade database and synthetic fixture.
require __DIR__.'/../private/bootstrap.php';
if(envv('APP_ENV')!=='development'||!str_contains(envv('DB_DSN'),'dbname=medical_upgrade_test'))throw new RuntimeException('Synthetic upgrade DB only');
$a=one("SELECT * FROM appointments WHERE id='BOOK0001'");
if($a['payment_mode']!=='Online'||$a['online_payment_mode']!==null)throw new RuntimeException('Historical mode not preserved');
$o=one("SELECT * FROM payment_orders WHERE id='test-order'");
$p=['id'=>'test-payment','order_id'=>'test-order','amount'=>50000,'currency'=>'INR','status'=>'captured','method'=>'upi','fee'=>100,'tax'=>18,'amount_refunded'=>0,'created_at'=>1700000000,'acquirer_data'=>['rrn'=>'synthetic-bank-reference']];
tx(function()use($o,$p){savePaymentTransaction($o,$p);savePaymentTransaction($o,array_replace($p,['status'=>'failed','method'=>null,'fee'=>null,'tax'=>null,'acquirer_data'=>[]]));});
$t=one("SELECT * FROM payment_transactions WHERE razorpay_payment_id='test-payment'");
if($t['online_payment_mode']!=='upi'||$t['payment_status']!=='captured'||(int)$t['gateway_fee_paise']!==100||(int)$t['tax_paise']!==18||$t['bank_reference']!=='synthetic-bank-reference'||(int)one("SELECT COUNT(*) AS n FROM payment_transactions")['n']!==1)throw new RuntimeException('Transaction metadata or retry failed');
echo "Historical NULL method, gateway metadata and non-regressing retries passed\n";
