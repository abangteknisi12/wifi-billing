<?php

declare(strict_types=1);

use App\Support\Config;

require dirname(__DIR__) . '/vendor/autoload.php';

/** @var array<string, mixed> $config */
$config = require dirname(__DIR__) . '/config/app.php';

// Tes integrasi memakai database terpisah agar data aplikasi tidak tersentuh.
$config['url'] = 'http://127.0.0.1:8080';
$config['database'] = [
    'host' => (string) (getenv('TEST_DB_HOST') ?: '127.0.0.1'),
    'port' => (int) (getenv('TEST_DB_PORT') ?: 3306),
    'database' => (string) (getenv('TEST_DB_DATABASE') ?: 'wifibilling_test'),
    'username' => (string) (getenv('TEST_DB_USERNAME') ?: 'wifibilling'),
    'password' => (string) (getenv('TEST_DB_PASSWORD') ?: 'wifibilling'),
];
$config['midtrans'] = [
    'server_key' => 'SB-Mid-server-test',
    'client_key' => 'SB-Mid-client-test',
    'production' => false,
];
$config['mikrotik'] = [
    'mode' => 'api',
    'host' => '',
    'port' => 0,
    'username' => '',
    'password' => '',
    'ssl' => false,
    'verify_tls' => true,
    'timeout' => 2,
];
$config['whatsapp'] = [
    'api_url' => 'http://127.0.0.1:3001',
    'api_key' => '',
    'timeout' => 2,
];
$config['settings']['installation_fee'] = '150000';
$config['settings']['installation_due_days'] = '3';
$config['settings']['grace_days'] = '3';
$config['settings']['invoice_lead_days'] = '7';
$config['settings']['midtrans_enabled'] = '1';

Config::set($config);

date_default_timezone_set((string) $config['timezone']);
mb_internal_encoding('UTF-8');
