<?php
/**
 * Router script for PHP's built-in web server.
 *
 * Serves existing static files from webroot/ directly and routes all other
 * requests through the Slim front controller.
 *
 * Usage:
 *   php -S 127.0.0.1:8142 -t webroot router.php
 */

$root = realpath(__DIR__ . '/webroot');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = realpath($root . rawurldecode($path));

if ($path !== '/' && $file !== false && is_file($file) && str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
    return false;
}

require $root . '/index.php';
