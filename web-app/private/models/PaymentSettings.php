<?php
// Credentials are encrypted before saving to MySQL. The key is never stored in the database.
function paymentSettings(): array {
    $row = one("SELECT value FROM portal_settings WHERE setting_key='razorpay_credentials'");
    if (!$row) return [];
    $record = json_decode($row['value'], true);
    $secret=envv('APP_CONFIG_KEY');
    if(!preg_match('/^[0-9a-fA-F]{64}$/',$secret))return [];
    $key = hex2bin($secret);
    if ($key === false || strlen($key)!==32) return [];
    $json = openssl_decrypt(base64_decode($record['cipher']), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, base64_decode($record['iv']), base64_decode($record['tag']));
    return $json===false ? [] : (json_decode($json,true) ?: []);
}
function savePaymentSettings(array $settings): void {
    $secret = envv('APP_CONFIG_KEY');
    if (!preg_match('/^[0-9a-fA-F]{64}$/',$secret)) throw new RuntimeException('Set APP_CONFIG_KEY to a securely generated 64-character hexadecimal value.');
    $iv = random_bytes(12);
    $cipher = openssl_encrypt(json_encode($settings,JSON_THROW_ON_ERROR),'aes-256-gcm',hex2bin($secret),OPENSSL_RAW_DATA,$iv,$tag);
    if ($cipher===false) throw new RuntimeException('Encryption failed');
    $record = json_encode(['cipher'=>base64_encode($cipher),'iv'=>base64_encode($iv),'tag'=>base64_encode($tag)]);
    q("INSERT INTO portal_settings(setting_key,value) VALUES ('razorpay_credentials',?) ON DUPLICATE KEY UPDATE value=VALUES(value)",[$record]);
}
