<?php

declare(strict_types=1);

// Router untuk PHP built-in server: sajikan file statis yang ada,
// selain itu teruskan ke front controller.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $path;

    if ($path !== '/' && is_file($file)) {
        return false;
    }
}

require __DIR__ . '/index.php';
