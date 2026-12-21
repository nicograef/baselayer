<?php
// Front controller: every request ends here (see .htaccess). Keep this file parseable by PHP 7.0.
if (PHP_VERSION_ID < 80300) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Baselayer needs PHP 8.3 or newer. This server runs PHP ' . PHP_VERSION . ".\n");
}

// The built-in dev server has no .htaccess: serve the same static whitelist here.
if (PHP_SAPI === 'cli-server') {
    $path = (string) parse_url(is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    if (preg_match('~^/((assets|themes)/[\w-]+\.css|media/[\w-]+\.(webp|png)|assets/fonts/[\w-]+\.woff2|assets/admin\.js|themes/[\w-]+/(script\.js|[\w-]+\.webp))$~', $path) && is_file(__DIR__ . $path)) {
        return false;
    }
}

define('BASELAYER', __DIR__);
require __DIR__ . '/app/bootstrap.php';
