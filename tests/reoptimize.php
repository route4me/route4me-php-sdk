<?php

namespace Route4Me;

use Countable;
use ErrorException;
use Route4Me\Enum\Endpoint;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// These functions capture the outgoing request without opening a connection.
function curl_init()
{
    return (object)['options' => []];
}

function curl_setopt_array($handle, $options)
{
    $handle->options = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $GLOBALS['capturedRequest'] = $handle->options;

    return '{"optimization_problem_id":"offline-optimization","state":4}';
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$optimization = new OptimizationProblem();
Route4Me::setBaseUrl('https://offline.invalid');
Route4Me::setApiKey('offline-key');

$body = [
    'addresses' => [['lat' => 40.25, 'lng' => -73.75]],
    'parameters' => ['route_name' => 'Reoptimization regression'],
];
$arrayParams = array_merge(['optimization_problem_id' => 'offline-optimization'], $body);
$modelParams = new OptimizationProblemParams();
$modelParams->optimization_problem_id = 'offline-optimization';
$modelParams->addresses = $body['addresses'];
$modelParams->parameters = $body['parameters'];
$defaultModel = new OptimizationProblemParams();
$defaultModel->optimization_problem_id = 'offline-optimization';
$configuredModel = new OptimizationProblemParams();
$configuredModel->optimization_problem_id = 'offline-optimization';
$configuredModel->setParameters(RouteParameters::fromArray(['route_name' => 'Synthetic parameter model']));
$configuredModelWithAddresses = clone $configuredModel;
$configuredModelWithAddresses->addresses = $body['addresses'];
$configuredModelBody = ['addresses' => $body['addresses'], 'parameters' => ['route_name' => 'Synthetic parameter model', 'store_route' => true]];

$cases = [
    'array with ID only' => [['optimization_problem_id' => 'offline-optimization'], null],
    'array with body' => [$arrayParams, $body],
    'array with disabled flag' => [array_merge($arrayParams, ['reoptimize' => 0]), $body],
    'object with body' => [(object)$arrayParams, $body],
    'object with disabled flag' => [(object)array_merge($arrayParams, ['reoptimize' => false]), $body],
    'SDK parameter model' => [$modelParams, $body],
    'default SDK model with no addresses' => [$defaultModel, ['addresses' => [], 'parameters' => ['store_route' => true]]],
    'configured SDK model with no addresses' => [$configuredModel, ['addresses' => [], 'parameters' => ['route_name' => 'Synthetic parameter model', 'store_route' => true]]],
    'configured SDK model with addresses' => [$configuredModelWithAddresses, $configuredModelBody],
];

foreach ($cases as $name => [$params, $expectedBody]) {
    $originalParams = serialize($params);
    $GLOBALS['capturedRequest'] = null;
    $result = $optimization->reoptimize($params);
    $request = $GLOBALS['capturedRequest'];

    if (($request[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PUT') {
        throw new RuntimeException('Expected PUT for ' . $name);
    }

    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    if ($url['host'] !== 'offline.invalid' || $url['path'] !== Endpoint::OPTIMIZATION_PROBLEM
        || $query !== ['optimization_problem_id' => 'offline-optimization', 'reoptimize' => '1']
    ) {
        throw new RuntimeException('Missing reoptimization query or target for ' . $name);
    }
    if (!in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER] ?? [], true)) {
        throw new RuntimeException('Missing reoptimization Bearer authorization for ' . $name);
    }

    $actualBody = $request[CURLOPT_POSTFIELDS] ?? null;
    if ($actualBody !== ($expectedBody === null ? null : json_encode($expectedBody))) {
        throw new RuntimeException('Unexpected request body for ' . $name);
    }

    if ($result !== ['optimization_problem_id' => 'offline-optimization', 'state' => 4]) {
        throw new RuntimeException('Unexpected response for ' . $name);
    }

    if (serialize($params) !== $originalParams) {
        throw new RuntimeException('Caller parameters changed for ' . $name);
    }
}

class CountableUpdateParameters implements Countable
{
    public string $route_name = 'Synthetic countable parameters';
    private int $size;

    public function __construct(int $size)
    {
        $this->size = $size;
    }

    public function count() : int
    {
        return $this->size;
    }
}

// Existing callers can pass extra fields without opting into directions.
$legacyUpdate = $arrayParams + ['directions' => true, 'show_directions' => true];
OptimizationProblem::update($legacyUpdate);
parse_str(parse_url($GLOBALS['capturedRequest'][CURLOPT_URL], PHP_URL_QUERY), $legacyQuery);
if ($legacyQuery !== ['optimization_problem_id' => 'offline-optimization']) {
    throw new RuntimeException('Direct update unexpectedly sent the directions flag');
}

$directionsModel = clone $configuredModel;
$directionsModel->optimization_problem_id = 'id &/1';
$directionsModel->reoptimize = false;
$options = ['optimization_problem_id' => 'id &/1', 'reoptimize' => true] + $body;
$directionsCases = [
    'enable directions on an array' => [$options, true, ['reoptimize' => '1', 'directions' => '1'], $body],
    'disable directions on a model' => [$directionsModel, false, ['reoptimize' => '0', 'directions' => '0'],
        ['addresses' => [], 'parameters' => ['route_name' => 'Synthetic parameter model', 'store_route' => true]]],
    'directions flag does not enable reoptimization' => [['optimization_problem_id' => 'id &/1'], true, ['directions' => '1'], null],
    'omit directions on an object' => [(object)['optimization_problem_id' => 'id &/1'], null, [], null],
];
foreach ($directionsCases as $name => [$params, $flag, $expectedFlags, $expectedBody]) {
    $before = serialize($params);
    $GLOBALS['capturedRequest'] = null;
    $result = OptimizationProblem::updateWithDirections($params, $flag);
    $request = $GLOBALS['capturedRequest'];
    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    if ($request[CURLOPT_CUSTOMREQUEST] !== 'PUT' || $url['host'] !== 'offline.invalid'
        || $url['path'] !== Endpoint::OPTIMIZATION_PROBLEM
        || $query !== ['optimization_problem_id' => 'id &/1'] + $expectedFlags
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Unexpected directions request for ' . $name);
    }
    if (($request[CURLOPT_POSTFIELDS] ?? null) !== ($expectedBody === null ? null : json_encode($expectedBody))
        || $result !== ['optimization_problem_id' => 'offline-optimization', 'state' => 4]
        || serialize($params) !== $before
    ) {
        throw new RuntimeException('Directions update changed the body, response or input for ' . $name);
    }
}

$GLOBALS['capturedRequest'] = null;

try {
    OptimizationProblem::updateWithDirections([], false);
    throw new RuntimeException('Expected a missing optimization ID to be rejected');
} catch (\InvalidArgumentException $expected) {
    if ($expected->getMessage() !== 'An optimization problem ID is required when setting directions.') {
        throw new RuntimeException('Missing-ID error did not identify the directions flag');
    }
    if ($GLOBALS['capturedRequest'] !== null) {
        throw new RuntimeException('Directions update sent a request without an optimization ID');
    }
}

class SerializedRouteParameters extends RouteParameters
{
    public $custom_extension;
    protected $internal_state = 'omit';
    private $private_state = 'omit';

    public function toArray()
    {
        $parameters = parent::toArray();
        $parameters['custom_extension'] = 'Synthetic serialization extension';

        return $parameters;
    }
}

$falsyModelFields = [
    'route_name' => '', 'route_time' => 0, 'shared_publicly' => false,
    'vehicle_id' => 'offline-vehicle', 'store_route' => false, 'avoidance_zones' => ['offline-zone'],
];
$falsyModel = RouteParameters::fromArray($falsyModelFields);
$emptyCountable = new CountableUpdateParameters(0);
$nonemptyCountable = new CountableUpdateParameters(1);
$plainParameters = (object)['route_name' => 'Synthetic plain parameters', 'flag' => false];
$emptyObject = (object)[];
$explicitClearing = ['vehicle_id' => null, 'avoidance_zones' => []];

// Model serialization omits unset fields; raw inputs keep deliberate null/empty values.
$directCases = [
    'default route parameter model' => [$defaultModel->parameters, true, ['store_route' => true]],
    'route parameter model' => [$configuredModel->parameters, true, ['route_name' => 'Synthetic parameter model', 'store_route' => true]],
    'configured falsy and assigned values' => [$falsyModel, true, $falsyModelFields],
    'model serialization override' => [new SerializedRouteParameters(), true, ['store_route' => true, 'custom_extension' => 'Synthetic serialization extension']],
    'plain object parameters' => [$plainParameters, true, $plainParameters],
    'empty object parameters' => [$emptyObject, true, $emptyObject],
    'nonempty array parameters' => [['route_name' => 'Synthetic array parameters'], true, ['route_name' => 'Synthetic array parameters']],
    'explicit clearing array' => [$explicitClearing, true, $explicitClearing],
    'explicit clearing object' => [(object)$explicitClearing, true, (object)$explicitClearing],
    'empty array parameters' => [[], false, []],
    'empty countable parameters' => [$emptyCountable, false, $emptyCountable],
    'nonempty countable parameters' => [$nonemptyCountable, true, $nonemptyCountable],
];
foreach ($directCases as $name => [$parameters, $hasBody, $expectedParameters]) {
    $values = ['optimization_problem_id' => 'offline-optimization', 'reoptimize' => false, 'addresses' => [], 'parameters' => $parameters];
    $sdkModel = new OptimizationProblemParams();
    $sdkModel->optimization_problem_id = $values['optimization_problem_id'];
    $sdkModel->reoptimize = false;
    $sdkModel->parameters = $parameters;
    foreach ([$values, (object)$values, $sdkModel] as $params) {
        $before = serialize($params);
        $GLOBALS['capturedRequest'] = null;
        $result = OptimizationProblem::update($params);
        $request = $GLOBALS['capturedRequest'];
        $url = parse_url($request[CURLOPT_URL]);
        parse_str($url['query'] ?? '', $query);
        if (($request[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PUT' || $url['host'] !== 'offline.invalid'
            || $url['path'] !== Endpoint::OPTIMIZATION_PROBLEM
            || $query !== ['optimization_problem_id' => 'offline-optimization', 'reoptimize' => '0']) {
            throw new RuntimeException('Direct update query changed for ' . $name);
        }
        if (!in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER] ?? [], true)) {
            throw new RuntimeException('Missing direct update Bearer authorization for ' . $name);
        }
        $expectedWire = $hasBody ? json_encode(['addresses' => [], 'parameters' => $expectedParameters]) : null;
        if (($request[CURLOPT_POSTFIELDS] ?? null) !== $expectedWire || serialize($params) !== $before) {
            throw new RuntimeException('Direct update body or caller input changed for ' . $name);
        }
        if ($result !== ['optimization_problem_id' => 'offline-optimization', 'state' => 4]) {
            throw new RuntimeException('Direct update response changed for ' . $name);
        }
    }
}

restore_error_handler();
