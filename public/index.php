<?php

declare(strict_types=1);

use App\Http\HttpException;
use App\Http\Router;
use App\Support\Config;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\Session;
use App\Support\ValidationException;
use App\View;

require dirname(__DIR__) . '/vendor/autoload.php';

/** @var array<string, mixed> $config */
$config = require dirname(__DIR__) . '/config/app.php';
Config::set($config);

date_default_timezone_set((string) $config['timezone']);
mb_internal_encoding('UTF-8');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$config['session']['secure'] = $isHttps || (bool) ($config['session']['secure'] ?? false);

Session::start((array) $config['session']);
Flash::boot();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self'; font-src 'self'; connect-src 'self'; base-uri 'self'; frame-ancestors 'self'; form-action 'self' https://app.midtrans.com https://app.sandbox.midtrans.com");

if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000');
}

/**
 * Tulis error ke log aplikasi tanpa menampilkan detail ke pengguna.
 */
$logError = static function (string $message) use ($config): void {
    $directory = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($directory)) {
        @mkdir($directory, 0775, true);
    }
    @file_put_contents(
        $directory . '/error.log',
        sprintf("[%s] %s\n", date('c'), $message),
        FILE_APPEND | LOCK_EX,
    );
};

/**
 * @param array<string, mixed> $config
 */
$renderError = static function (int $status, string $message, array $config, ?Throwable $exception = null, bool $debug = false): void {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');

    $view = new View();
    $settings = (array) ($config['settings'] ?? []);
    $details = $debug && $exception !== null ? $exception->getMessage() : null;

    try {
        $view->render('errors/error', [
            'status' => $status,
            'message' => $message,
            'details' => $details,
            'authUser' => null,
            'settings' => $settings,
            'currentPath' => '/',
            'pageTitle' => 'Error ' . $status,
            'view' => $view,
        ], 'public');
    } catch (Throwable) {
        echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Error</title><body><h1>Error ' . $status . '</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p></body></html>';
    }
};

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// CSRF untuk seluruh POST, kecuali webhook bertanda tangan.
if ($method === 'POST' && $path !== '/payments/midtrans/notification') {
    $token = $_POST['_token'] ?? null;

    if (!Csrf::verify(is_string($token) ? $token : null)) {
        $renderError(419, 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', $config, null, (bool) $config['debug']);
        exit;
    }
}

try {
    $router = new Router();
    require dirname(__DIR__) . '/routes/web.php';
    $router->dispatch($method, $path);
} catch (ValidationException $exception) {
    Flash::validation($exception->errors, $exception->old, $exception->getMessage());
    header('Location: ' . url($exception->redirectTo), true, 302);
    exit;
} catch (HttpException $exception) {
    foreach ($exception->headers as $name => $value) {
        header($name . ': ' . $value);
    }

    $renderError($exception->statusCode, $exception->getMessage(), $config, $exception, (bool) $config['debug']);
} catch (Throwable $exception) {
    $logError(sprintf(
        '%s: %s in %s:%d%s%s',
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        PHP_EOL,
        $exception->getTraceAsString(),
    ));

    $debug = (bool) $config['debug'];
    $message = $debug ? $exception->getMessage() : 'Terjadi kesalahan pada server. Silakan coba lagi beberapa saat lagi.';
    $renderError(500, $message, $config, $exception, $debug);
}
