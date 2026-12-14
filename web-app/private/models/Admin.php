<?php
function adminAppointments(string $date='', string $status='', bool $payments=false): array {
    $sql='SELECT a.*,d.name AS doctor_name,p.name AS patient_name FROM appointments a JOIN doctors d ON d.id=a.doctor_id JOIN patients p ON p.id=a.patient_id WHERE 1=1';
    $params=[];
    if($date!==''){$sql.=' AND a.visit_date=?';$params[]=$date;}
    if($status!==''){$sql.=' AND a.status=?';$params[]=$status;}
    if($payments)$sql.=' AND a.amount_paise>0';
    return q($sql.' ORDER BY visit_date DESC,created_at DESC LIMIT 500',$params)->fetchAll();
}
function adminPatients(string $search=''):array {
    return q('SELECT id,registration,name,mobile FROM patients WHERE name LIKE ? OR registration LIKE ? OR mobile LIKE ? ORDER BY name LIMIT 500',array_fill(0,3,'%'.$search.'%'))->fetchAll();
}
