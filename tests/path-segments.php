<?php

// Offline checks that a caller-supplied ID stays inside one URL path segment
// and cannot change which endpoint a request reaches.
//
// The SDK calls cURL functions without a leading backslash. The stubs below are
// declared in the SDK namespaces, so PHP resolves those calls to them instead of
// the real extension. The curl_exec stub throws StopRequest, so every request
// ends right after its URL is built and no response is parsed.
//
// The script prints nothing when every case passes. Otherwise it throws one
// exception that lists every failed case.

namespace Route4Me\Tests\PathSegments {
    use Error;
    use Route4Me\Exception\BadParam;
    use RuntimeException;
    use Throwable;

    // Extends Error, not Exception, so a catch (Exception) block in the SDK cannot hide it.
    final class StopRequest extends Error
    {
    }

    // Records which cURL functions the SDK called and the URL it set.
    final class CurlSpy
    {
        public static array $calls = [];

        public static $url;

        public static function reset(): void
        {
            self::$calls = [];
            self::$url = null;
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
            if (is_array($options) && array_key_exists(CURLOPT_URL, $options)) {
                self::$url = $options[CURLOPT_URL];
            }

            return true;
        }

        public static function setopt($option, $value)
        {
            self::$calls[] = 'curl_setopt';
            if ($option === CURLOPT_URL) {
                self::$url = $value;
            }

            return true;
        }

        public static function exec()
        {
            self::$calls[] = 'curl_exec';

            throw new StopRequest('Request stopped after the URL was built');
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
    }

    // Runs one case and records a failure message instead of stopping the script.
    final class Expect
    {
        public const API_KEY = '11111111111111111111111111111111';

        private static array $failures = [];

        // The URL sent to cURL must have exactly $expectedPath before its first "?"
        // and contain no "#". How the API key is sent is checked in bearer-auth.php.
        public static function path(string $case, callable $call, string $expectedPath, bool $allowTrailingSlash = false): void
        {
            $url = self::requestUrl($case, $call);
            if ($url === null) {
                return;
            }

            $queryStart = strpos($url, '?');
            $path = $queryStart === false ? $url : substr($url, 0, $queryStart);
            if ($allowTrailingSlash) {
                $path = rtrim($path, '/');
            }

            if ($path !== $expectedPath) {
                self::fail($case, 'expected path ' . $expectedPath . ', got URL ' . $url);

                return;
            }

            if (strpos($url, '#') !== false) {
                self::fail($case, 'URL contains a raw "#": ' . $url);
            }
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
                self::fail($case, 'the ID was not rejected, the request went to ' . self::describeValue(CurlSpy::$url));

                return;
            } catch (Throwable $error) {
                self::fail($case, 'expected BadParam, got ' . self::describe($error));

                return;
            }

            self::fail($case, 'expected BadParam, the call returned ' . self::describeValue($result));
        }

        // $call must return exactly $expected.
        public static function same(string $case, $expected, callable $call): void
        {
            CurlSpy::reset();

            try {
                $actual = $call();
            } catch (Throwable $error) {
                self::fail($case, 'expected ' . var_export($expected, true) . ', got ' . self::describe($error));

                return;
            }

            if ($actual !== $expected) {
                self::fail($case, 'expected ' . var_export($expected, true) . ', got ' . self::describeValue($actual));
            }
        }

        // Throws one exception that lists every failed case, if any case failed.
        public static function finish(): void
        {
            if (self::$failures !== []) {
                throw new RuntimeException(count(self::$failures) . ' path segment case(s) failed:' . PHP_EOL . implode(PHP_EOL, self::$failures));
            }
        }

        // Runs $call, which must stop at curl_exec. Returns the URL set on cURL,
        // or null after recording a failure.
        private static function requestUrl(string $case, callable $call): ?string
        {
            CurlSpy::reset();

            try {
                $result = $call();
            } catch (StopRequest $stop) {
                if (!is_string(CurlSpy::$url)) {
                    self::fail($case, 'curl_exec ran but no CURLOPT_URL was set');

                    return null;
                }

                return CurlSpy::$url;
            } catch (Throwable $error) {
                self::fail($case, 'expected a request, got ' . self::describe($error));

                return null;
            }

            self::fail($case, 'the call returned ' . self::describeValue($result) . ' without reaching curl_exec');

            return null;
        }

        private static function fail(string $case, string $message): void
        {
            self::$failures[] = $case . ': ' . $message;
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
    use Route4Me\Tests\PathSegments\CurlSpy;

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

// The V5 classes under test: these stubs catch any cURL call made from their own namespaces.
namespace Route4Me\V5\Orders {
    use Route4Me\Tests\PathSegments\CurlSpy;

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

namespace Route4Me\V5\RecurringRoutes {
    use Route4Me\Tests\PathSegments\CurlSpy;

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

namespace Route4Me\V5\PodWorkflows {
    use Route4Me\Tests\PathSegments\CurlSpy;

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

namespace Route4Me\V5\TeamManagement {
    use Route4Me\Tests\PathSegments\CurlSpy;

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
    use Route4Me\Tests\PathSegments\Expect;
    use Route4Me\V5\Orders\CustomField;
    use Route4Me\V5\Orders\Orders;
    use Route4Me\V5\PodWorkflows\PodWorkflows;
    use Route4Me\V5\RecurringRoutes\Schedules;
    use Route4Me\V5\TeamManagement\TeamManagement;
    use stdClass;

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

    Route4Me::setApiKey(Expect::API_KEY);

    $orderBase = 'https://wh.route4me.com/modules/api/v5.0/orders-platform';
    $customFieldBase = $orderBase . '/order-custom-user-fields';
    $scheduleBase = 'https://wh.route4me.com/modules/api/v5.0/recurring-routes/route-schedules';
    $workflowBase = 'https://wh.route4me.com/modules/api/v5.0/workflows';
    $teamUserBase = 'https://wh.route4me.com/modules/api/v5.0/team/users';
    $streetDataBase = 'https://rapid.route4me.com/street_data/';

    $hexId = 'A1B2C3D4E5F60718293A4B5C6D7E8F90';
    $uuid = '3fa85f64-5717-4562-b3fc-2c963f66afa6';

    // Route4Me::pathSegment(): case => [value, expected segment].
    $segments = [
        'hex ID' => [$hexId, $hexId],
        'UUID' => [$uuid, $uuid],
        'int ID' => [123, '123'],
        'int zero' => [0, '0'],
        'string zero' => ['0', '0'],
        'unreserved characters' => ['a-b_c.d~e', 'a-b_c.d~e'],
        'three dots' => ['...', '...'],
        'leading dot' => ['.a', '.a'],
        'dots inside' => ['a..b', 'a..b'],
        'question mark' => ['?', '%3F'],
        'hash' => ['#', '%23'],
        'pre-encoded slash' => ['%2F', '%252F'],
        'report injected query' => ['123?injected_param=1', '123%3Finjected_param%3D1'],
        'report fragment' => ['123#frag', '123%23frag'],
        'report pre-encoded traversal' => ['..%2F..%2Fteam%2Fusers%2F999', '..%252F..%252Fteam%252Fusers%252F999'],
        'space' => ['a b', 'a%20b'],
        'plus' => ['a+b', 'a%2Bb'],
        'backslash' => ['..\\..\\team', '..%5C..%5Cteam'],
        'semicolon' => ['a;b', 'a%3Bb'],
        'non-ASCII' => ['café', 'caf%C3%A9'],
    ];

    foreach ($segments as $case => [$value, $expected]) {
        Expect::same('pathSegment ' . $case, $expected, fn () => Route4Me::pathSegment($value));
    }

    $orders = new Orders();
    $schedules = new Schedules();
    $podWorkflows = new PodWorkflows();
    $team = new TeamManagement();
    $orderFields = ['first_name' => 'Jane'];
    $customField = new CustomField(['order_custom_field_label' => 'Custom Field New']);

    // Control from the report: a plain ID keeps its plain path.
    Expect::path('Orders::get control ID 123', fn () => $orders->get('123'), $orderBase . '/123');

    // String IDs passed to every V5 method under test: case => [ID, expected segment].
    $ids = [
        'hex ID' => [$hexId, $hexId],
        'UUID' => [$uuid, $uuid],
        'report injected query' => ['123?injected_param=1', '123%3Finjected_param%3D1'],
        'report fragment' => ['123#frag', '123%23frag'],
        'report pre-encoded traversal' => ['..%2F..%2Fteam%2Fusers%2F999', '..%252F..%252Fteam%252Fusers%252F999'],
    ];

    foreach ($ids as $case => [$id, $segment]) {
        Expect::path('Orders::get ' . $case, fn () => $orders->get($id), $orderBase . '/' . $segment);
        Expect::path('Orders::update ' . $case, fn () => $orders->update($id, $orderFields), $orderBase . '/' . $segment);
        Expect::path('Orders::delete ' . $case, fn () => $orders->delete($id), $orderBase . '/' . $segment);
        Expect::path('Orders::updateOrderCustomField ' . $case, fn () => $orders->updateOrderCustomField($id, $customField), $customFieldBase . '/' . $segment);
        Expect::path('Orders::deleteOrderCustomField ' . $case, fn () => $orders->deleteOrderCustomField($id), $customFieldBase . '/' . $segment);
        Expect::path('Schedules::getRouteSchedule ' . $case, fn () => $schedules->getRouteSchedule($id), $scheduleBase . '/' . $segment);
        // Stops at its first request; route-schedule-delete.php checks the whole sequence.
        Expect::path('Schedules::deleteRouteSchedule ' . $case, fn () => $schedules->deleteRouteSchedule($id), $scheduleBase . '/' . $segment);
        Expect::path('Schedules::deleteRouteSchedules ' . $case, fn () => $schedules->deleteRouteSchedules($id), $scheduleBase . '/' . $segment);
        Expect::path('PodWorkflows::getPodWorkflow ' . $case, fn () => $podWorkflows->getPodWorkflow($id), $workflowBase . '/' . $segment);
    }

    // An int ID keeps its plain URL.
    Expect::path('TeamManagement::getUser int ID', fn () => $team->getUser(999), $teamUserBase . '/999');

    // IDs that must be rejected with BadParam before any request is made: an
    // empty ID, a dot segment, and any ID that contains "/" anywhere.
    $rejected = [
        'empty string' => '',
        'single dot' => '.',
        'double dot' => '..',
        'slash' => '/',
        'leading slash' => '/123',
        'trailing slash' => '123/',
        'slash inside' => 'a/b',
        'trailing dot segment' => '123/..',
        'report path traversal' => '123/../../team/users/999',
    ];

    foreach ($rejected as $case => $id) {
        Expect::rejected('pathSegment ' . $case, fn () => Route4Me::pathSegment($id));
        Expect::rejected('Orders::get ' . $case, fn () => $orders->get($id));
        Expect::rejected('Orders::update ' . $case, fn () => $orders->update($id, $orderFields));
        Expect::rejected('Orders::delete ' . $case, fn () => $orders->delete($id));
        Expect::rejected('Orders::updateOrderCustomField ' . $case, fn () => $orders->updateOrderCustomField($id, $customField));
        Expect::rejected('Orders::deleteOrderCustomField ' . $case, fn () => $orders->deleteOrderCustomField($id));
        Expect::rejected('Schedules::getRouteSchedule ' . $case, fn () => $schedules->getRouteSchedule($id));
        Expect::rejected('Schedules::deleteRouteSchedule ' . $case, fn () => $schedules->deleteRouteSchedule($id));
        Expect::rejected('Schedules::deleteRouteSchedules ' . $case, fn () => $schedules->deleteRouteSchedules($id));
        Expect::rejected('PodWorkflows::getPodWorkflow ' . $case, fn () => $podWorkflows->getPodWorkflow($id));
    }

    // generateUrlPath() and Geocoding::getStreetData(), which builds its path with it.
    // A trailing slash after the last segment is tolerated.
    $streetFields = ['pk', 'offset', 'limit'];
    $objectParams = new stdClass();
    $objectParams->pk = 'a#b';
    $objectParams->limit = 10;

    Expect::same('generateUrlPath plain values', '4/5/10', fn () => rtrim(Route4Me::generateUrlPath($streetFields, ['pk' => 4, 'offset' => 5, 'limit' => 10]), '/'));
    Expect::same('generateUrlPath array keys out of field order', 'a%3Fb/5/10', fn () => rtrim(Route4Me::generateUrlPath($streetFields, ['limit' => 10, 'pk' => 'a?b', 'offset' => 5]), '/'));
    Expect::same('generateUrlPath object with offset not set', 'a%23b/10', fn () => rtrim(Route4Me::generateUrlPath($streetFields, $objectParams), '/'));

    Expect::path('Geocoding::getStreetData plain values', fn () => Geocoding::getStreetData(['pk' => 4, 'offset' => 5, 'limit' => 10]), $streetDataBase . '4/5/10', true);

    $rejectedPks = [
        'single dot' => '.',
        'double dot' => '..',
        'slash inside' => 'a/b',
        'traversal' => '../../team/users/999',
    ];

    foreach ($rejectedPks as $case => $pk) {
        Expect::rejected('generateUrlPath pk ' . $case, fn () => Route4Me::generateUrlPath($streetFields, ['pk' => $pk, 'offset' => 5, 'limit' => 10]));
        Expect::rejected('Geocoding::getStreetData pk ' . $case, fn () => Geocoding::getStreetData(['pk' => $pk, 'offset' => 5, 'limit' => 10]));
    }

    restore_error_handler();

    Expect::finish();
}
