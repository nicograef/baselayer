<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

const VERSION = '0.1.0';

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header_remove('X-Powered-By');

foreach (['helpers', 'lang', 'Store', 'Images', 'Auth', 'App', 'Admin'] as $file) {
    require __DIR__ . '/' . $file . '.php';
}

set_exception_handler(static function (\Throwable $e): void {
    error_log('Baselayer: ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo "Something went wrong. The server's error log has the details.\n";
});

(new App(BASELAYER))->run();
