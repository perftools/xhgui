<?php

namespace XHGui;

use ArrayAccess;

class Util
{
    public static function getBasePath(array|ArrayAccess $env): string
    {
        $scriptName = (string)parse_url($env['SCRIPT_NAME'] ?? '', PHP_URL_PATH);
        $scriptDir = str_replace('\\', '/', dirname($scriptName));
        $requestUri = (string)parse_url('http://example.com' . ($env['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $basePath = '';

        if ($scriptName !== '' && stripos($requestUri, $scriptName) === 0) {
            $basePath = $scriptName;
        } elseif ($scriptDir !== '/' && $scriptDir !== '.' && $scriptDir !== '' && stripos($requestUri, $scriptDir) === 0) {
            $basePath = $scriptDir;
        }

        return preg_replace_callback(
            '/(?:[^a-zA-Z0-9_\-\.~:@&=\+\$,\/;%]+|%(?![A-Fa-f0-9]{2}))/',
            static fn(array $match): string => rawurlencode($match[0]),
            rtrim($basePath, '/')
        );
    }

    /**
     * Returns an new ObjectId-like string, where its first 8
     * characters encode the current unix timestamp and the
     * next 16 are random.
     *
     * The length will always be 24 bytes.
     * NOTE: The above assumption will fail as the date value will overflow
     * past Feb 7 06:28:15 2106 UTC and Jan 19 03:14:07 2038 UTC on 32bit
     * systems
     *
     * @see https://php.net/manual/en/mongodb-bson-objectid.construct.php
     */
    public static function generateId(): string
    {
        return dechex(time()) . bin2hex(random_bytes(8));
    }
}
