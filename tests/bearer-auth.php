<?php

// Offline checks that the API key travels only in an "Authorization: Bearer"
// header: never in the request URL, never as an api_key query parameter, and
// never in a JSON body built from the query.
//
// The one exception is the host rapid.route4me.com (the street data service).
// Requests to it still carry the key as the api_key query parameter and get no
// Authorization header from the SDK.
//
// The SDK calls cURL functions without a leading backslash. The stubs below are
// declared in the SDK namespaces, so PHP resolves those calls to them instead of
// the real extension. They record every option the SDK sets. The curl_exec stub
// throws StopRequest, so every request ends right after it is built and no
// response is parsed.
//
// The script prints nothing when every case passes. Otherwise it throws one
// exception that lists every failed case.

namespace Route4Me\Tests\BearerAuth {
    use Error;
    use Route4Me\Exception\BadParam;
    use Route4Me\Route4Me;
    use RuntimeException;
    use Throwable;

    // Extends Error, not Exception, so a catch (Exception) block in the SDK cannot hide it.
    final class StopRequest extends Error
    {
    }

    // Records which cURL functions the SDK called and every option it set.
    final class CurlSpy
    {
        public static array $calls = [];

        // [option, value] pairs in the order the SDK set them, from both
        // curl_setopt_array and curl_setopt.
        public static array $options = [];

        public static function reset(): void
        {
            self::$calls = [];
            self::$options = [];
        }

        // Returns a real handle, so any cURL function that is not stubbed here still works.
        public static function init()
        {
            self::$calls[] = 'curl_init';

            return \curl_init();
        }

        public static function setoptArray($options)
        {
            self::$calls[] = 'curl_setopt_array';
            if (is_array($options)) {
                foreach ($options as $option => $value) {
                    self::$options[] = [$option, $value];
                }
            }

            return true;
        }

        public static function setopt($option, $value)
        {
            self::$calls[] = 'curl_setopt';
            self::$options[] = [$option, $value];

            return true;
        }

        public static function exec()
        {
            self::$calls[] = 'curl_exec';

            throw new StopRequest('Request stopped after it was built');
        }

        public static function getinfo($option)
        {
            self::$calls[] = 'curl_getinfo';

            return 200;
        }

        public static function called(string $name): bool
        {
            return in_array($name, self::$calls, true);
        }

        public static function wasSet(int $option): bool
        {
            foreach (self::$options as [$setOption]) {
                if ($setOption === $option) {
                    return true;
                }
            }

            return false;
        }

        // The value cURL uses for $option: the last one set, or null when it was never set.
        public static function last(int $option)
        {
            $value = null;
            foreach (self::$options as [$setOption, $setValue]) {
                if ($setOption === $option) {
                    $value = $setValue;
                }
            }

            return $value;
        }
    }

    // Runs one case and records a failure message instead of stopping the script.
    final class Expect
    {
        public const KEY = '0123456789abcdef0123456789ABCDEF'; // gitleaks:allow (fake test key)

        public const CALLER_KEY = 'caller-supplied-key';

        public const BASE_URL = 'https://example.test';

        public const PATH = '/api/check.php';

        public const USER_AGENT = 'User-Agent: Route4Me php-sdk';

        private static array $failures = [];

        // Sets $apiKey as the global key, then sends one request through
        // Route4Me::makeRequst(). baseUrl and url default to BASE_URL and PATH.
        // Returns true when the request reached curl_exec.
        public static function send(string $case, $apiKey, array $options): bool
        {
            $call = static function () use ($apiKey, $options) {
                Route4Me::setApiKey($apiKey);

                return Route4Me::makeRequst($options + ['baseUrl' => self::BASE_URL, 'url' => self::PATH]);
            };

            return self::request($case, $call);
        }

        // Runs $call, which must stop at curl_exec after setting a URL. Returns
        // true when it did, or false after recording a failure.
        public static function request(string $case, callable $call): bool
        {
            CurlSpy::reset();

            try {
                $result = $call();
            } catch (StopRequest $stop) {
                if (!is_string(CurlSpy::last(CURLOPT_URL))) {
                    self::fail($case, 'curl_exec ran but no CURLOPT_URL was set');

                    return false;
                }

                return true;
            } catch (Throwable $error) {
                self::fail($case, 'expected a request, got ' . self::describe($error));

                return false;
            }

            self::fail($case, 'the call returned ' . self::describeValue($result) . ' without reaching curl_exec');

            return false;
        }

        // $call must throw BadParam before curl_init or curl_exec runs.
        public static function rejected(string $case, callable $call): void
        {
            CurlSpy::reset();

            try {
                $result = $call();
            } catch (BadParam $error) {
                if (CurlSpy::called('curl_init') || CurlSpy::called('curl_exec')) {
                    self::fail($case, 'BadParam was thrown after cURL was called: ' . implode(', ', CurlSpy::$calls));
                }

                return;
            } catch (StopRequest $stop) {
                self::fail($case, 'the key was not rejected, the request went to ' . self::sentUrl());

                return;
            } catch (Throwable $error) {
                self::fail($case, 'expected BadParam, got ' . self::describe($error));

                return;
            }

            self::fail($case, 'expected BadParam, the call returned ' . self::describeValue($result));
        }

        // The URL sent to cURL must equal $expected.
        public static function url(string $case, string $expected): void
        {
            $url = self::sentUrl();
            if ($url !== $expected) {
                self::fail($case, 'expected URL ' . $expected . ', got ' . $url);
            }
        }

        // The URL sent to cURL must be $expectedPath, then "?", then a query that
        // holds exactly the name => value pairs in $expected, in any order and in
        // any URL encoding, with each name only once.
        public static function query(string $case, string $expectedPath, array $expected): void
        {
            $url = self::sentUrl();
            $queryStart = strpos($url, '?');
            if ($queryStart === false) {
                self::fail($case, 'expected a query string, got URL ' . $url);

                return;
            }

            if (substr($url, 0, $queryStart) !== $expectedPath) {
                self::fail($case, 'expected path ' . $expectedPath . ', got URL ' . $url);

                return;
            }

            $raw = (string)substr($url, $queryStart + 1);
            $names = [];
            foreach (explode('&', $raw) as $pair) {
                $names[] = urldecode(explode('=', $pair, 2)[0]);
            }

            if (count($names) !== count(array_unique($names))) {
                self::fail($case, 'a query parameter appears more than once: ' . $url);
            }

            parse_str($raw, $actual);
            $expectedStrings = array_map('strval', $expected);
            ksort($actual);
            ksort($expectedStrings);
            if ($actual !== $expectedStrings) {
                self::fail($case, 'expected query ' . var_export($expectedStrings, true) . ', got URL ' . $url);
            }
        }

        // The URL must not contain $secret, raw or URL-encoded.
        public static function urlLacks(string $case, string $secret): void
        {
            $url = self::sentUrl();
            foreach (array_unique([$secret, rawurlencode($secret), urlencode($secret)]) as $form) {
                if ($form !== '' && strpos($url, $form) !== false) {
                    self::fail($case, 'the URL contains ' . var_export($secret, true) . ': ' . $url);

                    return;
                }
            }
        }

        // The URL must have no api_key query parameter, not even an empty one, and
        // must not contain any of $secrets, raw or URL-encoded.
        public static function noKeyInUrl(string $case, string ...$secrets): void
        {
            $url = self::sentUrl();
            $queryStart = strpos($url, '?');
            parse_str($queryStart === false ? '' : (string)substr($url, $queryStart + 1), $query);
            if (array_key_exists('api_key', $query)) {
                self::fail($case, 'the URL has an api_key query parameter: ' . $url);
            }

            foreach ($secrets as $secret) {
                foreach (array_unique([$secret, rawurlencode($secret), urlencode($secret)]) as $form) {
                    if ($form !== '' && strpos($url, $form) !== false) {
                        self::fail($case, 'the URL contains the key ' . var_export($secret, true) . ': ' . $url);

                        break;
                    }
                }
            }
        }

        // The header list must carry $expectedLine as its only Authorization
        // header, or no Authorization header at all when $expectedLine is null.
        public static function authorization(string $case, ?string $expectedLine): void
        {
            $lines = self::authorizationLines();
            if ($expectedLine === null) {
                if ($lines !== []) {
                    self::fail($case, 'expected no Authorization header, got ' . self::describeLines($lines));
                }

                return;
            }

            if ($lines !== [$expectedLine]) {
                self::fail($case, 'expected exactly one header ' . var_export($expectedLine, true) . ', got ' . self::describeLines($lines));
            }
        }

        // The header list must carry exactly $count Authorization headers.
        public static function authorizationCount(string $case, int $count): void
        {
            $lines = self::authorizationLines();
            if (count($lines) !== $count) {
                self::fail($case, 'expected ' . $count . ' Authorization header(s), got ' . self::describeLines($lines));
            }
        }

        // The header list must contain $line exactly.
        public static function header(string $case, string $line): void
        {
            $headers = self::headers();
            if (!in_array($line, $headers, true)) {
                self::fail($case, 'header ' . var_export($line, true) . ' is missing from ' . self::describeLines($headers));
            }
        }

        // No header may contain $secret.
        public static function noHeaderContains(string $case, string $secret): void
        {
            foreach (self::headers() as $line) {
                if (strpos($line, $secret) !== false) {
                    self::fail($case, 'a header contains ' . var_export($secret, true) . ': ' . var_export($line, true));
                }
            }
        }

        // CURLOPT_POSTFIELDS must be a JSON object that has no api_key member,
        // holds every name => value pair in $expected, and contains none of $secrets.
        public static function jsonBody(string $case, array $expected, string ...$secrets): void
        {
            if (!CurlSpy::wasSet(CURLOPT_POSTFIELDS)) {
                self::fail($case, 'no CURLOPT_POSTFIELDS was set');

                return;
            }

            $raw = CurlSpy::last(CURLOPT_POSTFIELDS);
            if (!is_string($raw)) {
                self::fail($case, 'expected a JSON string body, got ' . self::describeValue($raw));

                return;
            }

            $body = json_decode($raw, true);
            if (!is_array($body)) {
                self::fail($case, 'the body is not a JSON object: ' . $raw);

                return;
            }

            if (array_key_exists('api_key', $body)) {
                self::fail($case, 'the body has an api_key member: ' . $raw);
            }

            foreach ($expected as $name => $value) {
                if (!array_key_exists($name, $body) || $body[$name] !== $value) {
                    self::fail($case, 'expected body member ' . $name . ' = ' . var_export($value, true) . ', got ' . $raw);
                }
            }

            foreach ($secrets as $secret) {
                if (strpos($raw, $secret) !== false) {
                    self::fail($case, 'the body contains the key ' . var_export($secret, true) . ': ' . $raw);
                }
            }
        }

        // Throws one exception that lists every failed case, if any case failed.
        public static function finish(): void
        {
            if (self::$failures !== []) {
                throw new RuntimeException(count(self::$failures) . ' bearer auth case(s) failed:' . PHP_EOL . implode(PHP_EOL, self::$failures));
            }
        }

        private static function sentUrl(): string
        {
            $url = CurlSpy::last(CURLOPT_URL);

            return is_string($url) ? $url : '';
        }

        // The header strings of the last CURLOPT_HTTPHEADER list; other entries are skipped.
        private static function headers(): array
        {
            $headers = CurlSpy::last(CURLOPT_HTTPHEADER);

            return is_array($headers) ? array_values(array_filter($headers, 'is_string')) : [];
        }

        // Headers whose name is "Authorization", compared without case.
        private static function authorizationLines(): array
        {
            $lines = [];
            foreach (self::headers() as $line) {
                $colon = strpos($line, ':');
                $name = $colon === false ? $line : substr($line, 0, $colon);
                if (strtolower(trim($name)) === 'authorization') {
                    $lines[] = $line;
                }
            }

            return $lines;
        }

        private static function fail(string $case, string $message): void
        {
            self::$failures[] = $case . ': ' . $message;
        }

        private static function describeLines(array $lines): string
        {
            if ($lines === []) {
                return '(none)';
            }

            $parts = [];
            foreach ($lines as $line) {
                $parts[] = var_export($line, true);
            }

            return implode(' | ', $parts);
        }

        private static function describe(Throwable $error): string
        {
            return get_class($error) . ' (' . $error->getMessage() . ')';
        }

        private static function describeValue($value): string
        {
            if ($value === null || is_scalar($value)) {
                return var_export($value, true);
            }

            if (is_object($value)) {
                return get_class($value);
            }

            return gettype($value);
        }
    }
}

// Route4Me::makeRequst() lives here, so these stubs receive its cURL calls.
namespace Route4Me {
    use Route4Me\Tests\BearerAuth\CurlSpy;

    function curl_init($url = null)
    {
        return CurlSpy::init();
    }

    function curl_setopt_array($handle, $options)
    {
        return CurlSpy::setoptArray($options);
    }

    function curl_setopt($handle, $option, $value)
    {
        return CurlSpy::setopt($option, $value);
    }

    function curl_exec($handle)
    {
        return CurlSpy::exec();
    }

    function curl_getinfo($handle, $option = null)
    {
        return CurlSpy::getinfo($option);
    }
}

// TeamManagement::bulkInsert() lives here: these stubs catch any cURL call made from its namespace.
namespace Route4Me\V5\TeamManagement {
    use Route4Me\Tests\BearerAuth\CurlSpy;

    function curl_init($url = null)
    {
        return CurlSpy::init();
    }

    function curl_setopt_array($handle, $options)
    {
        return CurlSpy::setoptArray($options);
    }

    function curl_setopt($handle, $option, $value)
    {
        return CurlSpy::setopt($option, $value);
    }

    function curl_exec($handle)
    {
        return CurlSpy::exec();
    }

    function curl_getinfo($handle, $option = null)
    {
        return CurlSpy::getinfo($option);
    }
}

namespace Route4Me {
    use ErrorException;
    use Route4Me\Tests\BearerAuth\Expect;
    use Route4Me\V5\TeamManagement\TeamManagement;

    // PSR-4 loader for the SDK sources, the same mapping as composer.json.
    spl_autoload_register(static function ($class) {
        $prefix = 'Route4Me\\';
        if (strpos($class, $prefix) !== 0) {
            return;
        }

        $file = __DIR__ . '/../src/Route4Me/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });

    set_error_handler(static function ($severity, $message, $file, $line) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }, E_WARNING | E_NOTICE);

    $key = Expect::KEY;
    $caller = Expect::CALLER_KEY;
    $bearer = 'Authorization: Bearer ' . $key;
    $endpoint = Expect::BASE_URL . Expect::PATH;
    $methods = ['GET', 'POST', 'PUT', 'DELETE', 'DELETEARRAY', 'ADD', 'PATCH'];
    $bodyMethods = ['POST', 'PUT', 'PATCH'];

    // The key set with setApiKey() goes into one "Authorization: Bearer <key>"
    // header next to the User-Agent, and never into the URL.
    $case = 'GET with a key: exact URL and headers';
    if (Expect::send($case, $key, ['method' => 'GET', 'query' => ['route_id' => 'R1']])) {
        Expect::url($case, $endpoint . '?route_id=R1');
        Expect::noKeyInUrl($case, $key);
        Expect::authorization($case, $bearer);
        Expect::header($case, Expect::USER_AGENT);
    }

    foreach ($methods as $method) {
        $case = $method . ' request with a key';
        $options = ['method' => $method, 'query' => ['route_id' => 'R1']];
        if (in_array($method, $bodyMethods, true)) {
            $options['body'] = ['name' => 'N1'];
        }

        if (Expect::send($case, $key, $options)) {
            Expect::noKeyInUrl($case, $key);
            Expect::authorization($case, $bearer);
            Expect::header($case, Expect::USER_AGENT);
        }
    }

    // A key without whitespace or control characters goes into the header
    // verbatim, not URL-encoded. "0" is a key too: only null and "" mean no key.
    $acceptedKeys = [
        'URL-special characters' => 'ab+c/d=e&f%41?g#h',
        'every printable ASCII character' => implode('', array_map('chr', range(0x21, 0x7E))),
        'value "0"' => '0',
    ];

    foreach ($acceptedKeys as $name => $acceptedKey) {
        $case = 'key with ' . $name;
        if (Expect::send($case, $acceptedKey, ['method' => 'GET', 'query' => ['route_id' => 'R1']])) {
            Expect::url($case, $endpoint . '?route_id=R1');
            Expect::authorization($case, 'Authorization: Bearer ' . $acceptedKey);
            if ($acceptedKey !== '0') {
                Expect::noKeyInUrl($case, $acceptedKey);
            }
        }
    }

    // Headers the caller passes are still sent, with the User-Agent and exactly
    // one Authorization header.
    $case = 'caller HTTPHEADER';
    if (Expect::send($case, $key, ['method' => 'POST', 'body' => ['name' => 'N1'], 'HTTPHEADER' => 'Content-Type: application/json'])) {
        Expect::header($case, 'Content-Type: application/json');
        Expect::header($case, Expect::USER_AGENT);
        Expect::authorization($case, $bearer);
    }

    $case = 'caller HTTPHEADERS';
    if (Expect::send($case, $key, ['method' => 'POST', 'body' => ['name' => 'N1'], 'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json']])) {
        Expect::header($case, 'Content-Type: application/json');
        Expect::header($case, 'Accept: application/json');
        Expect::header($case, Expect::USER_AGENT);
        Expect::authorization($case, $bearer);
    }

    $case = 'caller HTTPHEADER and HTTPHEADERS together';
    if (Expect::send($case, $key, ['method' => 'GET', 'HTTPHEADER' => 'X-One: 1', 'HTTPHEADERS' => ['X-Two: 2', 'X-Three: 3']])) {
        Expect::header($case, 'X-One: 1');
        Expect::header($case, 'X-Two: 2');
        Expect::header($case, 'X-Three: 3');
        Expect::header($case, Expect::USER_AGENT);
        Expect::authorization($case, $bearer);
    }

    // A caller's own Authorization header is sent as it is, and the SDK key is
    // not added next to it.
    $case = 'caller Authorization header in HTTPHEADERS';
    if (Expect::send($case, $key, ['method' => 'GET', 'HTTPHEADERS' => ['Authorization: Basic Y2FsbGVyOnNlY3JldA==']])) {
        Expect::authorizationCount($case, 1);
        Expect::authorization($case, 'Authorization: Basic Y2FsbGVyOnNlY3JldA==');
        Expect::noHeaderContains($case, $key);
        Expect::noKeyInUrl($case, $key);
    }

    // With no key set, no Authorization header is sent and the request still goes out.
    foreach (['null' => null, 'empty string' => ''] as $name => $noKey) {
        $case = $name . ' key';
        if (Expect::send($case, $noKey, ['method' => 'GET', 'query' => ['route_id' => 'R1']])) {
            Expect::url($case, $endpoint . '?route_id=R1');
            Expect::authorization($case, null);
            Expect::header($case, Expect::USER_AGENT);
        }

        $case = $name . ' key without a query';
        if (Expect::send($case, $noKey, ['method' => 'GET'])) {
            Expect::url($case, $endpoint);
            Expect::authorization($case, null);
        }

        $case = $name . ' key with caller headers';
        if (Expect::send($case, $noKey, ['method' => 'POST', 'body' => ['name' => 'N1'], 'HTTPHEADER' => 'Content-Type: application/json', 'HTTPHEADERS' => ['Accept: application/json']])) {
            Expect::header($case, 'Content-Type: application/json');
            Expect::header($case, 'Accept: application/json');
            Expect::header($case, Expect::USER_AGENT);
            Expect::authorization($case, null);
        }

        $case = $name . ' key with a caller api_key';
        if (Expect::send($case, $noKey, ['method' => 'GET', 'query' => ['route_id' => 'R1', 'api_key' => $caller]])) {
            Expect::url($case, $endpoint . '?route_id=R1');
            Expect::authorization($case, null);
            Expect::noHeaderContains($case, $caller);
        }

        foreach (['DELETEARRAY', 'ADD'] as $method) {
            $case = $method . ' with a ' . $name . ' key and a caller api_key';
            if (Expect::send($case, $noKey, ['method' => $method, 'query' => ['territory_id' => 'T1', 'api_key' => $caller]])) {
                Expect::noKeyInUrl($case, $caller);
                Expect::jsonBody($case, ['territory_id' => 'T1'], $caller);
                Expect::authorization($case, null);
            }
        }
    }

    // An api_key the caller puts into the query is dropped from the URL and from
    // the JSON body built from the query. The other query params stay.
    $case = 'GET with a caller api_key between other params';
    if (Expect::send($case, $key, ['method' => 'GET', 'query' => ['route_id' => 'R1', 'api_key' => $caller, 'limit' => 10]])) {
        Expect::url($case, $endpoint . '?route_id=R1&limit=10');
        Expect::noKeyInUrl($case, $key, $caller);
        Expect::authorization($case, $bearer);
        Expect::noHeaderContains($case, $caller);
    }

    $case = 'GET with only a caller api_key';
    if (Expect::send($case, $key, ['method' => 'GET', 'query' => ['api_key' => $caller]])) {
        Expect::url($case, $endpoint);
        Expect::authorization($case, $bearer);
    }

    $case = 'GET with an empty caller api_key';
    if (Expect::send($case, $key, ['method' => 'GET', 'query' => ['api_key' => '']])) {
        Expect::url($case, $endpoint);
        Expect::authorization($case, $bearer);
    }

    foreach ($methods as $method) {
        $case = $method . ' request with a caller api_key';
        $options = ['method' => $method, 'query' => ['route_id' => 'R1', 'api_key' => $caller]];
        if (in_array($method, $bodyMethods, true)) {
            $options['body'] = ['name' => 'N1'];
        }

        if (Expect::send($case, $key, $options)) {
            Expect::noKeyInUrl($case, $key, $caller);
            Expect::authorization($case, $bearer);
            Expect::noHeaderContains($case, $caller);
        }
    }

    foreach (['DELETEARRAY', 'ADD'] as $method) {
        $case = $method . ' body with a caller api_key';
        if (Expect::send($case, $key, ['method' => $method, 'query' => ['territory_id' => 'T1', 'api_key' => $caller, 'limit' => 10]])) {
            Expect::jsonBody($case, ['territory_id' => 'T1', 'limit' => 10], $key, $caller);
        }

        $case = $method . ' body without a caller api_key';
        if (Expect::send($case, $key, ['method' => $method, 'query' => ['territory_id' => 'T1']])) {
            Expect::jsonBody($case, ['territory_id' => 'T1'], $key);
        }
    }

    // A query that is empty after api_key and null values are removed gives a
    // URL without a trailing "?".
    $emptyQueries = [
        'no query option' => ['method' => 'GET'],
        'an empty query' => ['method' => 'GET', 'query' => []],
        'only null query values' => ['method' => 'GET', 'query' => ['route_id' => null]],
        'a POST body and no query' => ['method' => 'POST', 'body' => ['name' => 'N1']],
    ];

    foreach ($emptyQueries as $name => $options) {
        $case = 'URL with ' . $name;
        if (Expect::send($case, $key, $options)) {
            Expect::url($case, $endpoint);
            Expect::authorization($case, $bearer);
        }
    }

    // A key with whitespace or a control character (bytes 0x00-0x20 and 0x7F)
    // is rejected with BadParam before any request is made.
    $badKeys = [
        'CR LF' => "abc\r\nX-Injected: 1",
        'space' => 'abc def',
        'tab' => "abc\tdef",
        'NUL' => 'abc' . chr(0x00) . 'def',
        'leading space' => ' ' . $key,
        'trailing LF' => $key . "\n",
    ];
    for ($byte = 0x00; $byte <= 0x20; ++$byte) {
        $badKeys[sprintf('byte 0x%02X', $byte)] = 'abc' . chr($byte) . 'def';
    }
    $badKeys['byte 0x7F'] = 'abc' . chr(0x7F) . 'def';

    foreach ($badKeys as $name => $badKey) {
        $call = static function () use ($badKey) {
            Route4Me::setApiKey($badKey);

            return Route4Me::makeRequst(['baseUrl' => Expect::BASE_URL, 'url' => Expect::PATH, 'method' => 'GET', 'query' => ['route_id' => 'R1']]);
        };
        Expect::rejected('key with ' . $name, $call);
    }

    foreach ($methods as $method) {
        $call = static function () use ($method) {
            Route4Me::setApiKey("abc\r\nX-Injected: 1");

            return Route4Me::makeRequst(['baseUrl' => Expect::BASE_URL, 'url' => Expect::PATH, 'method' => $method, 'query' => ['route_id' => 'R1']]);
        };
        Expect::rejected($method . ' request with a CR LF key', $call);
    }

    // TeamManagement::bulkInsert() passes its own api_key and conflicts query
    // fields: api_key is dropped, conflicts stays, the key goes into the header.
    Route4Me::setApiKey($key);
    $team = new TeamManagement();
    $bulkInsertUrl = 'https://wh.route4me.com/modules/api/v5.0/team/bulk-insert';
    $users = [
        [
            'new_password' => '12345&Qwerty',
            'member_first_name' => 'Tusha I',
            'member_last_name' => 'Pupkindzes',
            'member_email' => 'the_I@best.com',
            'member_type' => 'SUB_ACCOUNT_DRIVER',
            'OWNER_MEMBER_ID' => 1,
        ],
    ];

    $bulkInsertCases = [
        'caller api_key and conflicts' => [['api_key' => 'other', 'conflicts' => 'x'], $bulkInsertUrl . '?conflicts=x'],
        'conflicts only' => [['conflicts' => 'x'], $bulkInsertUrl . '?conflicts=x'],
        'only a caller api_key' => [['api_key' => 'other'], $bulkInsertUrl],
        'no options' => [null, $bulkInsertUrl],
    ];

    foreach ($bulkInsertCases as $name => [$bulkOptions, $expectedUrl]) {
        $case = 'TeamManagement::bulkInsert with ' . $name;
        $call = static function () use ($team, $users, $bulkOptions, $key) {
            Route4Me::setApiKey($key);

            return $team->bulkInsert($users, $bulkOptions);
        };
        if (Expect::request($case, $call)) {
            Expect::url($case, $expectedUrl);
            Expect::noKeyInUrl($case, $key, 'other');
            Expect::authorization($case, $bearer);
            Expect::header($case, Expect::USER_AGENT);
        }
    }

    $case = 'TeamManagement::bulkInsert with a null key';
    $call = static function () use ($team, $users) {
        Route4Me::setApiKey(null);

        return $team->bulkInsert($users, ['api_key' => 'other', 'conflicts' => 'x']);
    };
    if (Expect::request($case, $call)) {
        Expect::url($case, $bulkInsertUrl . '?conflicts=x');
        Expect::authorization($case, null);
    }

    $call = static function () use ($team, $users) {
        Route4Me::setApiKey("abc\r\nX-Injected: 1");

        return $team->bulkInsert($users, ['conflicts' => 'x']);
    };
    Expect::rejected('TeamManagement::bulkInsert with a CR LF key', $call);

    // Requests to the host rapid.route4me.com keep the scheme from before the
    // Bearer change: the global key goes into the api_key query parameter, no
    // Authorization header is added, a caller api_key is replaced by the global
    // key, and a key with whitespace is not rejected.
    $rapidBase = 'https://rapid.route4me.com/street_data/';
    $rapidPath = '4/5/10/';
    $rapidEndpoint = $rapidBase . $rapidPath;

    $rapidExactCases = [
        'no query option' => ['method' => 'GET'],
        'an empty query' => ['method' => 'GET', 'query' => []],
        'a caller api_key' => ['method' => 'GET', 'query' => ['api_key' => $caller]],
        'an empty caller api_key' => ['method' => 'GET', 'query' => ['api_key' => '']],
    ];

    foreach ($rapidExactCases as $name => $options) {
        $case = 'rapid.route4me.com GET with ' . $name;
        if (Expect::send($case, $key, $options + ['baseUrl' => $rapidBase, 'url' => $rapidPath])) {
            Expect::url($case, $rapidEndpoint . '?api_key=' . $key);
            Expect::authorization($case, null);
            Expect::noHeaderContains($case, $key);
            Expect::urlLacks($case, $caller);
        }
    }

    $case = 'rapid.route4me.com GET with other query params';
    if (Expect::send($case, $key, ['baseUrl' => $rapidBase, 'url' => $rapidPath, 'method' => 'GET', 'query' => ['route_id' => 'R1', 'limit' => 10]])) {
        Expect::query($case, $rapidEndpoint, ['route_id' => 'R1', 'limit' => 10, 'api_key' => $key]);
        Expect::authorization($case, null);
        Expect::noHeaderContains($case, $key);
    }

    $case = 'rapid.route4me.com GET with a caller api_key between other params';
    if (Expect::send($case, $key, ['baseUrl' => $rapidBase, 'url' => $rapidPath, 'method' => 'GET', 'query' => ['route_id' => 'R1', 'api_key' => $caller, 'limit' => 10]])) {
        Expect::query($case, $rapidEndpoint, ['route_id' => 'R1', 'limit' => 10, 'api_key' => $key]);
        Expect::urlLacks($case, $caller);
        Expect::authorization($case, null);
        Expect::noHeaderContains($case, $caller);
    }

    // The host is what counts, not the street_data path.
    $case = 'rapid.route4me.com outside the street_data path';
    if (Expect::send($case, $key, ['baseUrl' => 'https://rapid.route4me.com/other/', 'url' => 'path', 'method' => 'GET'])) {
        Expect::url($case, 'https://rapid.route4me.com/other/path?api_key=' . $key);
        Expect::authorization($case, null);
    }

    // A key with whitespace is not validated for rapid.route4me.com: the request
    // goes out and the key is the api_key query value.
    $rapidWhitespaceKeys = [
        'space' => 'abc def',
        'tab' => "abc\tdef",
        'CR LF' => "abc\r\nX-Injected: 1",
        'leading space' => ' ' . $key,
        'trailing LF' => $key . "\n",
    ];

    foreach ($rapidWhitespaceKeys as $name => $whitespaceKey) {
        $case = 'rapid.route4me.com GET with a key with ' . $name;
        if (Expect::send($case, $whitespaceKey, ['baseUrl' => $rapidBase, 'url' => $rapidPath, 'method' => 'GET'])) {
            Expect::query($case, $rapidEndpoint, ['api_key' => $whitespaceKey]);
            Expect::authorization($case, null);
            Expect::noHeaderContains($case, $whitespaceKey);
        }
    }

    // The Geocoding street data methods go to rapid.route4me.com.
    $geocodingCases = [
        'Geocoding::getStreetData' => [
            static function () {
                return Geocoding::getStreetData(['pk' => 4, 'offset' => 5, 'limit' => 10]);
            },
            'https://rapid.route4me.com/street_data/4/5/10/?api_key=' . $key,
        ],
        'Geocoding::getZipCode' => [
            static function () {
                return Geocoding::getZipCode(['zipcode' => '00601', 'offset' => 5, 'limit' => 10]);
            },
            'https://rapid.route4me.com/street_data/zipcode/00601/5/10/?api_key=' . $key,
        ],
        'Geocoding::getService' => [
            static function () {
                return Geocoding::getService(['zipcode' => '00601', 'housenumber' => 17, 'offset' => 5, 'limit' => 10]);
            },
            'https://rapid.route4me.com/street_data/service/00601/17/5/10/?api_key=' . $key,
        ],
    ];

    foreach ($geocodingCases as $case => [$geocodingCall, $expectedUrl]) {
        $call = static function () use ($geocodingCall, $key) {
            Route4Me::setApiKey($key);

            return $geocodingCall();
        };
        if (Expect::request($case, $call)) {
            Expect::url($case, $expectedUrl);
            Expect::authorization($case, null);
            Expect::noHeaderContains($case, $key);
        }
    }

    // Any other host keeps the Bearer scheme, even on the street_data path or
    // with "rapid.route4me.com" elsewhere in the URL.
    $otherStreetDataBases = [
        'example.test on the street_data path' => 'https://example.test/street_data/',
        'a host that starts with rapid.route4me.com' => 'https://rapid.route4me.com.example.test/street_data/',
        'rapid.route4me.com in the path of another host' => 'https://example.test/rapid.route4me.com/street_data/',
    ];

    foreach ($otherStreetDataBases as $name => $otherBase) {
        $case = 'Bearer for ' . $name;
        if (Expect::send($case, $key, ['baseUrl' => $otherBase, 'url' => $rapidPath, 'method' => 'GET'])) {
            Expect::url($case, $otherBase . $rapidPath);
            Expect::noKeyInUrl($case, $key);
            Expect::authorization($case, $bearer);
        }

        $case = 'Bearer for ' . $name . ' with a caller api_key';
        if (Expect::send($case, $key, ['baseUrl' => $otherBase, 'url' => $rapidPath, 'method' => 'GET', 'query' => ['api_key' => $caller]])) {
            Expect::url($case, $otherBase . $rapidPath);
            Expect::noKeyInUrl($case, $key, $caller);
            Expect::authorization($case, $bearer);
            Expect::noHeaderContains($case, $caller);
        }

        $call = static function () use ($otherBase, $rapidPath) {
            Route4Me::setApiKey('abc def');

            return Route4Me::makeRequst(['baseUrl' => $otherBase, 'url' => $rapidPath, 'method' => 'GET']);
        };
        Expect::rejected('Bearer for ' . $name . ' with a key with a space', $call);
    }

    restore_error_handler();

    Expect::finish();
}
