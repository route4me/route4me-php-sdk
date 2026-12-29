<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/CurlHttpClient.php';

// Feed an in-process response chain into the public client without networking.
function curl_init()
{
    return (object)['options' => [], 'requests' => [], 'effectiveUrl' => '', 'status' => 0];
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    if ($GLOBALS['responses'] === []) {
        throw new RuntimeException('Unexpected additional transfer');
    }
    $response = array_shift($GLOBALS['responses']);
    $handle->requests[] = $handle->options[CURLOPT_URL];
    $handle->effectiveUrl = $response['effectiveUrl'] ?? $handle->options[CURLOPT_URL];
    $handle->status = $response['status'];

    return 'HTTP/1.1 ' . $response['status'] . " Test\r\n"
        . implode("\r\n", $response['headers']) . "\r\n\r\n" . $response['body'];
}

function curl_getinfo($handle, $option)
{
    if ($option === CURLINFO_HTTP_CODE) {
        return $handle->status;
    }
    if ($option === CURLINFO_EFFECTIVE_URL) {
        return $handle->effectiveUrl;
    }
    throw new RuntimeException('Unexpected cURL info option');
}

function curl_errno($handle)
{
    return 0;
}

function curl_close($handle)
{
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$base = 'https://origin.invalid:8443/a/b/current.php?old=1#stale';
$cases = [
    ['directory relative', $base, 'next.php', 'https://origin.invalid:8443/a/b/next.php'],
    ['parent relative', $base, '../next', 'https://origin.invalid:8443/a/next'],
    ['dot segments', $base, './next/../final', 'https://origin.invalid:8443/a/b/final'],
    ['root relative', $base, '/top/./next', 'https://origin.invalid:8443/top/next'],
    ['network path', $base, '//other.invalid:9443/new', 'https://other.invalid:9443/new'],
    ['absolute URL', $base, 'https://other.invalid:9443/new', 'https://other.invalid:9443/new'],
    ['absolute URL without path', $base, 'https://other.invalid', 'https://other.invalid'],
    ['absolute dot segments', $base, 'https://other.invalid/a/../next', 'https://other.invalid/next'],
    ['network path without path', $base, '//other.invalid', 'https://other.invalid'],
    ['query only', $base, '?new=2', 'https://origin.invalid:8443/a/b/current.php?new=2'],
    ['zero query', $base, '?0', 'https://origin.invalid:8443/a/b/current.php?0'],
    ['empty query', $base, '?', 'https://origin.invalid:8443/a/b/current.php?'],
    ['fragment only', $base, '#step', 'https://origin.invalid:8443/a/b/current.php?old=1#step'],
    ['empty query with fragment', $base, '?#step', 'https://origin.invalid:8443/a/b/current.php?#step'],
    ['zero path', $base, '0', 'https://origin.invalid:8443/a/b/0'],
    ['root', $base, '/', 'https://origin.invalid:8443/'],
    ['current directory', $base, '.', 'https://origin.invalid:8443/a/b/'],
    ['parent directory', $base, '..', 'https://origin.invalid:8443/a/'],
    ['above root', $base, '../../../../final', 'https://origin.invalid:8443/final'],
    ['encoded segments', $base, '/%2e%2e/next', 'https://origin.invalid:8443/%2e%2e/next'],
    ['literal percent in path', $base, '/bad%escape', 'https://origin.invalid:8443/bad%escape'],
    ['literal percent in query', $base, '/search?discount=50%', 'https://origin.invalid:8443/search?discount=50%'],
    ['backslash in path', $base, '/a\\b', 'https://origin.invalid:8443/a\\b'],
    ['backslash in query', $base, '?folder=a\\b', 'https://origin.invalid:8443/a/b/current.php?folder=a\\b'],
    ['space in path', $base, 'next page', 'https://origin.invalid:8443/a/b/next%20page'],
    ['spaces and escapes', $base, '/a%20b c?q=x y%2Bz', 'https://origin.invalid:8443/a%20b%20c?q=x%20y%2Bz'],
    ['percent in base path', 'https://origin.invalid/50%/start', 'next', 'https://origin.invalid/50%/next'],
    ['percent in base query', 'https://origin.invalid/start?discount=50%', 'next', 'https://origin.invalid/next'],
    ['query dot segments', $base, 'next?value=/../keep', 'https://origin.invalid:8443/a/b/next?value=/../keep'],
    ['fragment dot segments', $base, 'next#fragment/../keep', 'https://origin.invalid:8443/a/b/next#fragment/../keep'],
    ['repeated slash', $base, '/double//keep', 'https://origin.invalid:8443/double//keep'],
    ['base without path', 'https://origin.invalid:8443', 'next', 'https://origin.invalid:8443/next'],
    ['empty base query', 'https://origin.invalid/path?', '#step', 'https://origin.invalid/path?#step'],
    ['directory base', 'https://origin.invalid:8443/a/b/', 'next', 'https://origin.invalid:8443/a/b/next'],
    ['IPv6 authority', 'https://[2001:db8::1]:8443/a/b', '../next', 'https://[2001:db8::1]:8443/next'],
];

foreach ([301, 302] as $status) {
    foreach ($cases as [$name, $initialUrl, $location, $expectedUrl]) {
        $GLOBALS['responses'] = [
            ['status' => $status, 'headers' => ['lOcAtIoN: ' . $location], 'body' => 'redirect'],
            ['status' => 200, 'headers' => ['Content-Type: text/plain'], 'body' => 'final'],
        ];
        $client = new CurlHttpClient();
        $result = $client->fetchUrl($initialUrl);
        if ($result !== 'final' || $client->ch->requests !== [$initialUrl, $expectedUrl]
            || $client->getEffectiveUrl() !== $expectedUrl || $GLOBALS['responses'] !== []
        ) {
            throw new RuntimeException('Incorrect redirect for ' . $name . ' (' . $status . ')');
        }
    }
}

$unusableHeaders = [
    'missing' => ['Content-Type: text/plain'],
    'different header name' => ['X-Location: /wrong'],
    'empty' => ['Location:', 'X-Next: /wrong'],
    'whitespace only' => ["Location: \t  "],
    'missing authority' => ['Location: https://'],
    'absolute file reference without authority' => ['Location: file:/tmp/example'],
    'absolute HTTP reference without authority' => ['Location: http:relative'],
    'invalid port' => ['Location: https://other.invalid:99999/next'],
    'space in authority' => ['Location: https://bad host.invalid/next'],
    'backslash in authority' => ['Location: //bad\\host.invalid/next'],
    'invalid escape in authority' => ['Location: https://bad%host.invalid/next'],
    'control character' => ["Location: /bad\x01value"],
    'invalid relative first segment' => ['Location: :broken'],
];

// Repetition makes a leaked static redirect count fail beyond its 20-hop limit.
for ($iteration = 0; $iteration < 3; ++$iteration) {
    foreach ($unusableHeaders as $name => $headers) {
        $GLOBALS['responses'] = [['status' => 302, 'headers' => $headers, 'body' => 'original response']];
        $client = new CurlHttpClient();
        if ($client->fetchUrl($base) !== 'original response' || $client->ch->requests !== [$base]) {
            throw new RuntimeException('Unusable Location did not preserve the response: ' . $name);
        }
    }
}

// A relative Location needs an effective URL with a scheme and authority.
$GLOBALS['responses'] = [
    [
        'status' => 302,
        'headers' => ['Location: next'],
        'body' => 'original response',
        'effectiveUrl' => 'http:relative',
    ],
];
$client = new CurlHttpClient();
if ($client->fetchUrl($base) !== 'original response' || $client->ch->requests !== [$base]) {
    throw new RuntimeException('A base without authority was used for redirection');
}

// Each hop resolves against cURL's effective URL from that response.
$GLOBALS['responses'] = [
    ['status' => 302, 'headers' => ['Location: next'], 'body' => '', 'effectiveUrl' => 'https://effective.invalid:9443/dir/current'],
    ['status' => 301, 'headers' => ['Location: ?page=2'], 'body' => ''],
    ['status' => 302, 'headers' => ['Location: ../done'], 'body' => ''],
    ['status' => 200, 'headers' => ['Content-Type: text/plain'], 'body' => 'chain complete'],
];
$client = new CurlHttpClient();
if ($client->fetchUrl($base) !== 'chain complete' || $client->ch->requests !== [
    $base,
    'https://effective.invalid:9443/dir/next',
    'https://effective.invalid:9443/dir/next?page=2',
    'https://effective.invalid:9443/done',
]) {
    throw new RuntimeException('Redirect chain did not follow effective URLs');
}

// Keep the existing loop cap and verify that reaching it does not poison reuse.
$GLOBALS['responses'] = array_fill(0, 21, ['status' => 302, 'headers' => ['Location: /loop'], 'body' => 'loop']);
$client = new CurlHttpClient();
if ($client->fetchUrl($base) !== false || count($client->ch->requests) !== 20) {
    throw new RuntimeException('Redirect loop cap changed');
}
$GLOBALS['responses'] = [['status' => 200, 'headers' => ['Content-Type: text/plain'], 'body' => 'recovered']];
if ($client->fetchUrl($base) !== 'recovered') {
    throw new RuntimeException('Redirect loop counter was not reset');
}

restore_error_handler();
