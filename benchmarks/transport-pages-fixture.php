<?php

namespace Route4Me;

use RuntimeException;

// Fake handles never reach ext-curl. Counters are disabled in timing mode.
class PageFixtureHandle
{
    public $options = [];
    public $id = 0;
    private $counted;
    private $released = false;

    public function __construct()
    {
        $this->counted = !empty($GLOBALS['pageCountWork']);
        if ($this->counted) {
            $this->id = ++$GLOBALS['pageStats']['handles_created'];
            ++$GLOBALS['pageStats']['handles_live'];
            $GLOBALS['pageStats']['handles_peak'] = max($GLOBALS['pageStats']['handles_peak'], $GLOBALS['pageStats']['handles_live']);
        }
    }

    public function release()
    {
        if (!$this->released && $this->counted) {
            --$GLOBALS['pageStats']['handles_live'];
            ++$GLOBALS['pageStats']['handles_released'];
        }
        $this->released = true;
    }

    public function __destruct()
    {
        $this->release();
    }
}

function curl_init()
{
    if (PHP_VERSION_ID < 80000) {
        // PHP 7 cURL handles are resources. The client indexes them by numeric ID.
        $resource = fopen('php://memory', 'r');
        if ($resource === false) {
            throw new RuntimeException('Unable to create an offline handle');
        }
        $GLOBALS['pageHandles'][(int)$resource] = new PageFixtureHandle();

        return $resource;
    }

    return new PageFixtureHandle();
}

function pageHandle($handle) : PageFixtureHandle
{
    return PHP_VERSION_ID < 80000 ? $GLOBALS['pageHandles'][(int)$handle] : $handle;
}

function curl_setopt($handle, $option, $value)
{
    pageHandle($handle)->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $handle = pageHandle($handle);
    $url = $handle->options[CURLOPT_URL] ?? '';
    if (!isset($GLOBALS['pageResponses'][$url])) {
        throw new RuntimeException('Unexpected request outside the offline page fixture');
    }
    $response = $GLOBALS['pageResponses'][$url];
    if (!empty($GLOBALS['pageCountWork'])) {
        $expected = [
            CURLOPT_HTTPGET => true, CURLOPT_TIMEOUT => 5, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true, CURLOPT_VERBOSE => false, CURLOPT_FAILONERROR => true,
            CURLOPT_ENCODING => 'gzip, deflate', CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'offline-page-fixture', CURLOPT_HTTPHEADER => ['Expect:'],
        ];
        foreach ($expected as $option => $value) {
            if (($handle->options[$option] ?? null) !== $value) {
                throw new RuntimeException('Page request changed a transport default');
            }
        }
        if (isset($handle->options[CURLOPT_POSTFIELDS]) || !empty($handle->options[CURLOPT_POST])) {
            throw new RuntimeException('Page request unexpectedly sent a body');
        }
        $GLOBALS['pageStats']['requests'][] = ['url' => $url, 'handle' => $handle->id];
        $GLOBALS['pageStats']['response_body_bytes'] += strlen($response['body']);
        $GLOBALS['pageStats']['response_wire_bytes'] += strlen($response['wire']);
    }

    return $response['wire'];
}

function curl_getinfo($handle, $option)
{
    if ($option === CURLINFO_HTTP_CODE) {
        return 200;
    }
    if ($option === CURLINFO_EFFECTIVE_URL) {
        return pageHandle($handle)->options[CURLOPT_URL];
    }
    throw new RuntimeException('Unexpected offline cURL info option');
}

function curl_errno($handle)
{
    return 0;
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
    // PHP 8 CurlHandle lifetime follows object reachability, not curl_close().
    if (PHP_VERSION_ID < 80000) {
        pageHandle($handle)->release();
        unset($GLOBALS['pageHandles'][(int)$handle]);
        fclose($handle);
    }
}

function pageFixture(int $recordsPerPage, int $pages) : array
{
    $responses = [];
    for ($page = 1; $page <= $pages + 1; ++$page) {
        $body = '';
        if ($page <= $pages) {
            for ($row = 0; $row < $recordsPerPage; ++$row) {
                $body .= $page . '|' . str_pad((string)($row % 7), 9, '0', STR_PAD_LEFT)
                    . '|' . $row . '|0|' . ($row % 3 === 0 ? 'false' : 'true') . '|Québec / 東京' . "\n";
            }
        }
        $url = 'https://transport-fixture.invalid/pages/' . $page . '?per_page=' . $recordsPerPage;
        $responses[$url] = [
            'body' => $body,
            'wire' => "HTTP/1.1 200 OK\r\nContent-Type: application/octet-stream\r\n\r\n" . $body,
        ];
    }

    return $responses;
}

function pageCpuMicroseconds() : int
{
    $usage = getrusage();

    return 1000000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + $usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec'];
}
