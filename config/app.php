<?php

declare(strict_types=1);

use App\Support\Env;

Env::load(dirname(__DIR__) . '/.env');

return [
    'name' => Env::get('APP_NAME', 'NetBill'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim(Env::get('APP_URL', 'http://localhost'), '/'),
    'key' => Env::get('APP_KEY', ''),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),

    'database' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => (int) Env::get('DB_PORT', '3306'),
        'database' => Env::get('DB_DATABASE', 'wifibilling'),
        'username' => Env::get('DB_USERNAME', 'wifibilling'),
        'password' => Env::get('DB_PASSWORD', ''),
    ],

    'session' => [
        'name' => Env::get('SESSION_NAME', 'netbill_session'),
        'lifetime' => 60 * 60 * 4,
        'secure' => (bool) preg_match('/^https:/i', Env::get('APP_URL', '')),
    ],

    'admin' => [
        'name' => Env::get('ADMIN_NAME', 'Administrator'),
        'email' => Env::get('ADMIN_EMAIL', 'admin@netbill.test'),
        'password' => Env::get('ADMIN_PASSWORD', ''),
    ],

    'midtrans' => [
        'server_key' => Env::get('MIDTRANS_SERVER_KEY', ''),
        'client_key' => Env::get('MIDTRANS_CLIENT_KEY', ''),
        'production' => Env::bool('MIDTRANS_IS_PRODUCTION', false),
    ],

    'mikrotik' => [
        'mode' => Env::get('MIKROTIK_MODE', 'api'),
        'host' => Env::get('MIKROTIK_HOST', ''),
        'port' => (int) Env::get('MIKROTIK_PORT', '0'),
        'username' => Env::get('MIKROTIK_USERNAME', ''),
        'password' => Env::get('MIKROTIK_PASSWORD', ''),
        'ssl' => Env::bool('MIKROTIK_SSL', false),
        'verify_tls' => Env::bool('MIKROTIK_TLS_VERIFY', true),
        'timeout' => (int) Env::get('MIKROTIK_TIMEOUT', '5'),
    ],

    'uploads' => [
        'max_bytes' => 4 * 1024 * 1024,
        'mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ],
    ],

    // Nilai awal pengaturan yang dapat diubah admin lewat panel.
    'settings' => [
        'company_name' => 'NetBill',
        'company_tagline' => 'Internet cepat, tagihan mudah.',
        'company_phone' => '0812-0000-0000',
        'company_email' => 'halo@netbill.id',
        'company_address' => 'Jl. Contoh No. 1, Indonesia',
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
        'bank_account_name' => 'NetBill Internet',
        'installation_fee' => '150000',
        'installation_due_days' => '3',
        'grace_days' => '3',
        'invoice_lead_days' => '7',
        'midtrans_enabled' => '0',
        'mikrotik_enabled' => '0',
        'mikrotik_default_profile' => 'default',
        'mikrotik_isolir_profile' => 'isolir',
        'mikrotik_suspend_mode' => 'disable',
        'mikrotik_kick_active' => '1',
    ],
];
