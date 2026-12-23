<?php
// Copy config.local.example.php to config.local.php and fill in values.
// This directory must remain outside the public website root.
$settings = [
    'APP_ENV' => 'production',
    'DB_DSN' => 'mysql:host=localhost;dbname=medical_web;charset=utf8mb4',
    'DB_USER' => '',
    'DB_PASSWORD' => '',
    'SYNC_API_KEY' => '',
    'SMS_API_URL' => '',
    'SMS_API_KEY' => '',
    'APP_CONFIG_KEY' => '', // 64 hexadecimal characters, keep private
    'RECAPTCHA_SITE_KEY' => '',
    'RECAPTCHA_SECRET_KEY' => '',
];
return $settings;
