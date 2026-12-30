<?php

namespace Route4Me\Tests\Offline;

use LogicException;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class HttpFixture
{
    public static $status = 200;
    public static $error = '';
    private static $body;
    private static $ready = false;
    private static $options = [];

    public static function respond($body, int $status = 200, string $error = ''): void
    {
        self::$body = $body;
        self::$status = $status;
        self::$error = $error;
        self::$options = [];
        self::$ready = true;
    }

    public static function options(): array
    {
        return self::$options;
    }

    public static function execute($handle)
    {
        if (!self::$ready) {
            throw new LogicException('An unexpected offline transfer was attempted.');
        }
        self::$ready = false;
        self::$options = $handle->options;

        return self::$body;
    }
}

namespace Route4Me;

use LogicException;
use Route4Me\Tests\Offline\HttpFixture;

// No native cURL handle or connection is created by these fixture functions.
function curl_init()
{
    return (object)['options' => []];
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_setopt_array($handle, array $options)
{
    foreach ($options as $option => $value) {
        curl_setopt($handle, $option, $value);
    }

    return true;
}

function curl_exec($handle)
{
    return HttpFixture::execute($handle);
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new LogicException('Unexpected cURL information requested by the offline suite.');
    }

    return HttpFixture::$status;
}

function curl_error($handle)
{
    return HttpFixture::$error;
}

function curl_close($handle)
{
}
