<?php
function findPatient(string $id): ?array {
    return one('SELECT * FROM patients WHERE id=?', [$id]);
}
function patientAppointments(string $id, string $status='', bool $paidOnly=false): array {
    $sql = 'SELECT a.*, d.name AS doctor_name FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.patient_id=?';
    $params = [$id];
    if ($status !== '') { $sql .= ' AND a.status=?'; $params[] = $status; }
    if ($paidOnly) $sql .= ' AND a.amount_paise>0';
    return q($sql.' ORDER BY visit_date DESC, created_at DESC',$params)->fetchAll();
}
function patientAppointment(string $id, string $patientId): ?array {
    return one('SELECT a.*,d.name AS doctor_name FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.id=? AND a.patient_id=?',[$id,$patientId]);
}
