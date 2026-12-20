<?php
// Historical clinic bills are separate from gateway transactions. Only explicit
// mappings with a matching payment reference link a bill to a website booking.
function syncClinicPayment(array $p): void {
    $year=$p['financial_year']??null;
    $bill=filter_var($p['clinic_bill_no']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(($p['clinic_provider']??null)!=='mssql'||!is_string($year)||!preg_match('/^[0-9]{4}$/D',$year)||$bill===false)
        throw new RuntimeException('Invalid clinic bill identity');
    $mode=paymentText($p['payment_mode']??null,50);
    $registration=syncClinicIdentifier($p['clinic_patient_id']??null);
    $status=paymentText($p['bill_status']??null,50);
    $amount=$p['amount_paid_paise']??null;
    if($amount!==null&&!is_int($amount))throw new RuntimeException('Invalid clinic bill amount');
    $at=$p['billed_at']??null;
    if($at!==null&&(!is_string($at)||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$at)))throw new RuntimeException('Invalid clinic bill date');
    $appointment=null;
    if(is_string($p['web_booking_id']??null)&&is_string($p['payment_id']??null)&&$p['payment_id']!==''){
        $appointment=one("SELECT internal_id,online_payment_mode FROM appointments WHERE id=? AND payment_id=? AND clinic_provider='mssql' AND clinic_patient_id=?",[$p['web_booking_id'],$p['payment_id'],$registration]);
    }
    $existing=one("SELECT appointment_internal_id FROM clinic_payment_records WHERE clinic_provider='mssql' AND financial_year=? AND clinic_bill_no=? FOR UPDATE",[$year,$bill]);
    if($existing&&$existing['appointment_internal_id']!==null&&$appointment&&(string)$existing['appointment_internal_id']!==(string)$appointment['internal_id'])
        throw new RuntimeException('Conflicting clinic bill mapping');
    q("INSERT INTO clinic_payment_records(clinic_provider,financial_year,clinic_bill_no,clinic_patient_id,appointment_internal_id,amount_paid_paise,payment_mode,online_payment_mode,bill_status,billed_at)
      VALUES('mssql',?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE clinic_patient_id=VALUES(clinic_patient_id),
      appointment_internal_id=COALESCE(appointment_internal_id,VALUES(appointment_internal_id)),
      amount_paid_paise=VALUES(amount_paid_paise),payment_mode=COALESCE(VALUES(payment_mode),payment_mode),
      online_payment_mode=COALESCE(online_payment_mode,VALUES(online_payment_mode)),bill_status=VALUES(bill_status),billed_at=VALUES(billed_at)",
      [$year,$bill,$registration,$appointment['internal_id']??null,$amount,$mode,$appointment['online_payment_mode']??null,$status,$at]);
}
