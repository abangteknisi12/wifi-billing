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

    'whatsapp' => [
        'api_url' => rtrim(Env::get('WA_API_URL', 'http://127.0.0.1:3001'), '/'),
        'api_key' => Env::get('WA_API_KEY', ''),
        'timeout' => (int) Env::get('WA_API_TIMEOUT', '10'),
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
        'company_phone' => '082284665609',
        'company_email' => 'halo@netbill.id',
        'company_address' => 'Jl. Contoh No. 1, Indonesia',
        'bank_name' => 'NAGARI',
        'bank_account_number' => '05020234000445',
        'bank_account_name' => 'HENDRA YONO',
        'payment_accounts' => json_encode([
            ['label' => 'NAGARI', 'number' => '05020234000445', 'holder' => 'HENDRA YONO', 'type' => 'bank'],
            ['label' => 'BRI', 'number' => '548701015172538', 'holder' => 'HENDRA YONO', 'type' => 'bank'],
            ['label' => 'BNI', 'number' => '1387519982', 'holder' => 'HENDRA YONO', 'type' => 'bank'],
            ['label' => 'BTN', 'number' => '119301500010783', 'holder' => 'HENDRA YONO', 'type' => 'bank'],
            ['label' => 'SEABANK', 'number' => '901342161869', 'holder' => 'HENDRA YONO', 'type' => 'bank'],
            ['label' => 'DANA', 'number' => '082284665609', 'holder' => 'HENDRA YONO', 'type' => 'ewallet'],
            ['label' => 'OVO', 'number' => '082284665609', 'holder' => 'HENDRA YONO', 'type' => 'ewallet'],
            ['label' => 'LINKaja', 'number' => '082284665609', 'holder' => 'HENDRA YONO', 'type' => 'ewallet'],
            ['label' => 'ShopeePay', 'number' => '082284665609', 'holder' => 'HENDRA YONO', 'type' => 'ewallet'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'payment_note' => "INFO PELANGGAN - HARAP TEPAT WAKTU, BIAR INTERNET TIDAK TERPUTUS.\nUntuk iuran offline dan online, pembayaran tersedia di rekening berikut:",
        'payment_qr_image' => 'img/qris-hf-media.jpg',
        'payment_qr_file' => '',
        'support_website' => 'https://hfmedia.my.id',
        'support_whatsapp' => '082284665609',
        'support_cs' => '085173355609',
        'installation_fee' => '150000',
        'installation_due_days' => '3',
        'grace_days' => '3',
        'invoice_lead_days' => '7',
        'midtrans_enabled' => '0',
        'whatsapp_notify_enabled' => '0',
        'mikrotik_enabled' => '0',
        'mikrotik_default_profile' => 'default',
        'mikrotik_isolir_profile' => 'isolir',
        'mikrotik_suspend_mode' => 'disable',
        'mikrotik_kick_active' => '1',
    ],
];
