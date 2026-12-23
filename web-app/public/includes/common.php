<?php
// Common helpers for normal PHP pages. No frontend framework or build step.
require_once __DIR__ . '/../../private/bootstrap.php';
sessionStart();
require_once __DIR__.'/../../private/models/Patient.php';
require_once __DIR__.'/../../private/models/Doctor.php';
require_once __DIR__.'/../../private/models/Admin.php';
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function rupees($paise): string { return '₹'.number_format((int)$paise / 100, 2); }
function signedInPatient(): array {
    if (empty($_SESSION['patient'])) { header('Location: login.php'); exit; }
    $p = findPatient($_SESSION['patient']);
    if (!$p || $p['mobile'] !== ($_SESSION['mobile'] ?? null)) { session_unset(); header('Location: login.php'); exit; }
    return $p;
}
function signedInAdmin(): void {
    if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
}
function formStart(string $op, string $prefix='../'): void {
    echo '<form method="post" action="'.e($prefix.'api/v1/index.php?op='.$op).'"><input type="hidden" name="_web_form" value="1"><input type="hidden" name="_csrf" value="'.e($_SESSION['csrf']).'">';
}
function flash(): void {
    if (isset($_SESSION['flash'])) { echo '<p class="notice" role="alert">'.e($_SESSION['flash']).'</p>'; unset($_SESSION['flash']); }
}
function status($a): string { return cleanAppointment($a)['status']; }

function portalDate(string $date): string {
    $value=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    return $value?$value->format('D, d M Y'):$date;
}
function portalQueueTime(string $utc): string {
    try {return (new DateTimeImmutable($utc,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M, h:i A');}
    catch(Throwable $e){return $utc;}
}
function portalStatusTone(string $status): string {
    return match($status){
        'CONFIRMED','PAID','COMPLETED','NOT_REQUIRED'=>'success',
        'PAYMENT_PENDING','AWAITING_SYNC','REFUND_PENDING','CANCELLATION_REQUESTED'=>'warning',
        'CANCELLED','REFUNDED'=>'danger',
        default=>'info'
    };
}
