<?php
return [
    'ALLOW_TEST_DATA_RESET' => '0', // Enable only on disposable test data; disable immediately after reset.
    'APP_DEBUG' => '0', // Set 1 only for local synthetic-data debugging; details remain in server logs.
    'APP_ENV' => 'development', // development uses synthetic OTP and test payment
    'DB_DSN' => 'mysql:host=127.0.0.1;port=3306;dbname=medical_web;charset=utf8mb4',
    'DB_USER' => 'medical_web',
    'DB_PASSWORD' => '',
    'SYNC_API_KEY' => '', // same random 32+ character key in router configuration
    'SMS_API_URL' => '',
    'SMS_API_KEY' => '',
    'APP_CONFIG_KEY' => '', // 64 hexadecimal characters, keep private
    'RECAPTCHA_SITE_KEY' => '',
    'RECAPTCHA_SECRET_KEY' => '',
];
