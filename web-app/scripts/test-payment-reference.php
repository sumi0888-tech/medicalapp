<?php
// Isolated synthetic gateway test: no credentials and no network calls.
class TestResponse extends RuntimeException {public $data; public $status; function __construct($data,$status){$this->data=$data;$this->status=$status;}}
function patient(){return 'web-patient';}
function envv($key){return match($key){'RAZORPAY_KEY_ID'=>'test-key','RAZORPAY_KEY_SECRET'=>'synthetic-secret','APP_ENV'=>'development',default=>''};}
function fail($message,$code=400){throw new TestResponse($message,$code);}
function respond($data,$code=200){throw new TestResponse($data,$code);}
function one($sql,$params){
    if(str_contains($sql,'JOIN appointments'))return ['id'=>'order_test','appointment_id'=>'DEMO1234'];
    if(str_contains($sql,'FROM appointments')){if($params!==['DEMO1234','web-patient'])throw new Exception('Patient scope missing');return ['amount_paise'=>40000,'internal_id'=>12];}
    if(str_contains($sql,'FROM payment_orders'))return null;
    throw new Exception('Unexpected query');
}
function q($sql,$params){if($params!==['order_test','DEMO1234',40000,12])throw new Exception('Order references not saved');}
function gateway($path,$payload){
    if($path!=='orders'||$payload!==['amount'=>40000,'currency'=>'INR','receipt'=>'DEMO1234','notes'=>['booking_reference'=>'DEMO1234']])throw new Exception('Incorrect gateway order reference');
    return ['id'=>'order_test'];
}
$op='payment-order';$v=['id'=>'DEMO1234'];
try{include __DIR__.'/../private/actions/payment-order.php';throw new Exception('No response');}
catch(TestResponse $e){if($e->status!==200||$e->data['booking_reference']!=='DEMO1234'||$e->data['order_id']!=='order_test')throw new Exception('Wrong checkout reference');}
$op='payment-verify';$v=['razorpay_order_id'=>'order_test','booking_reference'=>'OTHER'];
try{include __DIR__.'/../private/actions/payment-verify.php';throw new Exception('No response');}
catch(TestResponse $e){if($e->status!==409||$e->data!=='Booking reference mismatch')throw new Exception('Mismatched booking not rejected');}
require __DIR__.'/../private/views/receipt-pdf.php';
$pdf=receiptPdf([['Patient','Demo (Patient)'],['Booking reference','DEMO1234'],['Registration no.','10000']],'INR 400.00','Paid',true);
if(!str_starts_with($pdf,'%PDF-1.4')||!str_contains($pdf,'DEMO1234')||!str_contains($pdf,'Demo \\(Patient\\)')||!str_ends_with($pdf,"%%EOF\n"))throw new Exception('Invalid receipt PDF');
if(receiptPdfSupports([['Patient','रवि']]))throw new Exception('Unicode must use browser PDF fallback');
echo "Gateway reference, wrong-booking rejection and PDF serialization passed\n";
