<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Authentication;

require_once __DIR__ . '/../../vendor/autoload.php';

$sessionCookie = getenv('R4M_OA_SESSION_COOKIE');

try {
    Authentication::logout($sessionCookie === false ? null : $sessionCookie);
    echo "OA logout request completed.\n";
} catch (ApiError | BadParam $error) {
    fwrite(STDERR, "OA logout request failed.\n");
    exit(1);
}
