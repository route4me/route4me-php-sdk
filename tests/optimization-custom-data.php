<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Addresses\Address as AddressV5;
use Route4Me\V5\OptimizationProblem as OptimizationProblemV5;
use Route4Me\V5\OptimizationProblemParams as OptimizationProblemParamsV5;
use Route4Me\V5\Routes\RouteParameters as RouteParametersV5;
use RuntimeException;
use stdClass;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// All shared-transport cURL calls are intercepted; no connection is opened.
function curl_init()
{
    return (object)['options' => [], 'status' => 0];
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
    if (!isset($GLOBALS['customDataResponse'])) {
        throw new RuntimeException('Unexpected optimization request');
    }
    $GLOBALS['customDataRequest'] = $handle->options;
    [$handle->status, $body] = $GLOBALS['customDataResponse'];
    unset($GLOBALS['customDataResponse']);

    return $body;
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $handle->status;
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

function expectCustomData($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function prepareCustomDataResponse($body, $status = 200)
{
    Route4Me::setBaseUrl('https://offline.invalid');
    Route4Me::setApiKey('offline-custom-data-key');
    $GLOBALS['customDataRequest'] = null;
    $GLOBALS['customDataResponse'] = [$status, $body];
}

function checkCustomDataRequest($method, $expectedQuery)
{
    $request = $GLOBALS['customDataRequest'];
    expectCustomData(is_array($request), 'Missing optimization request');
    $actualMethod = $request[CURLOPT_CUSTOMREQUEST] ?? (!empty($request[CURLOPT_POST]) ? 'POST' : 'GET');
    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    ksort($query);
    ksort($expectedQuery);
    expectCustomData($actualMethod === $method, 'Unexpected optimization method');
    expectCustomData(
        $url['scheme'] === 'https' && $url['host'] === 'offline.invalid'
        && $url['path'] === '/api.v4/optimization_problem.php',
        'Unexpected optimization endpoint'
    );
    expectCustomData($query === $expectedQuery, 'Unexpected optimization query or carried-over values');
    expectCustomData(
        ($request[CURLOPT_HTTPHEADER] ?? []) === [
            'User-Agent: Route4Me php-sdk', 'Authorization: Bearer offline-custom-data-key',
        ],
        'Unexpected optimization authorization'
    );
    if ($method === 'GET') {
        expectCustomData(!array_key_exists(CURLOPT_POSTFIELDS, $request), 'GET unexpectedly has a body');

        return null;
    }
    expectCustomData(is_string($request[CURLOPT_POSTFIELDS] ?? null), 'Expected a JSON optimization body');

    return json_decode($request[CURLOPT_POSTFIELDS], false, 512, JSON_THROW_ON_ERROR);
}

function checkCustomDataMap($parameters, $present, $value, $label)
{
    expectCustomData($parameters instanceof stdClass, 'Expected parameter object for ' . $label);
    $included = $present && $value !== null;
    expectCustomData(property_exists($parameters, 'custom_data') === $included, 'Unexpected custom_data presence for ' . $label);
    if ($included) {
        expectCustomData($parameters->custom_data instanceof stdClass, 'Custom data must be a JSON object for ' . $label);
        expectCustomData((array)$parameters->custom_data === $value, 'Custom data values changed for ' . $label);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    // Existing V5 hydration uses these undeclared properties. Do not hide new
    // dynamic properties or deprecations in either route parameter model.
    if ($severity === E_DEPRECATED) {
        foreach (['parameters', 'optimization_problem_id', 'links'] as $property) {
            if ($message === 'Creation of dynamic property Route4Me\\V5\\OptimizationProblem::$' . $property . ' is deprecated') {
                return true;
            }
        }
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$cases = [
    'unset' => [false, null],
    'null' => [true, null],
    'named map' => [true, ['team' => 'Synthetic team', 'empty' => '', 'zero' => '0', 'unicode' => 'café']],
    'numeric keys' => [true, [0 => 'zero', 1 => 'one']],
    'empty map' => [true, []],
];
$versions = [
    'V4' => [OptimizationProblem::class, OptimizationProblemParams::class, RouteParameters::class, Address::class],
    'V5' => [OptimizationProblemV5::class, OptimizationProblemParamsV5::class, RouteParametersV5::class, AddressV5::class],
];
$requestCount = 0;
foreach ($versions as $version => [$problemClass, $paramsClass, $routeParamsClass, $addressClass]) {
    foreach ($cases as $name => [$present, $value]) {
        $label = $version . ' ' . $name;
        $fields = ['route_name' => 'Synthetic ' . $label, 'route_date' => 1700000000, 'rt' => false];
        if ($present) {
            $fields['custom_data'] = $value;
        }
        $parameters = $routeParamsClass::fromArray($fields);
        $params = new $paramsClass();
        $params->setParameters($parameters);
        $params->redirect = false;
        $params->directions = 0;
        $params->addAddress($addressClass::fromArray(['lat' => 0, 'lng' => 1, 'is_depot' => false]));
        $before = serialize($params);
        $responseFields = $fields;
        if ($present && $value !== null) {
            $responseFields['custom_data'] = (object)$value;
        }
        $response = json_encode(['optimization_problem_id' => 'offline-' . $requestCount, 'parameters' => $responseFields]);
        prepareCustomDataResponse($response);
        $created = $problemClass::optimize($params);
        $wire = checkCustomDataRequest('POST', ['redirect' => '0', 'directions' => '0']);
        checkCustomDataMap($wire->parameters, $present, $value, $label . ' POST');
        expectCustomData(
            $wire->parameters->route_name === $fields['route_name']
            && $wire->parameters->route_date === 1700000000 && $wire->parameters->rt === false,
            'Unrelated POST parameters changed'
        );
        expectCustomData(
            count($wire->addresses) === 1 && $wire->addresses[0]->lat === 0
            && $wire->addresses[0]->lng === 1 && $wire->addresses[0]->is_depot === false
            && $wire->depots === [],
            'Address collections changed'
        );
        expectCustomData(serialize($params) === $before && $params->parameters === $parameters, 'POST changed caller-owned data');

        $getParams = new $paramsClass();
        $getParams->optimization_problem_id = 'offline-' . $requestCount;
        $getParams->format = 'json';
        $beforeGet = serialize($getParams);
        prepareCustomDataResponse($response);
        $fetched = $problemClass::get($getParams);
        checkCustomDataRequest('GET', ['optimization_problem_id' => $getParams->optimization_problem_id, 'format' => 'json']);
        expectCustomData(serialize($getParams) === $beforeGet, 'GET changed caller-owned parameters');
        foreach ([$created, $fetched] as $result) {
            expectCustomData($result instanceof $problemClass && $result->parameters instanceof $routeParamsClass, 'Lost typed optimization response');
            expectCustomData(property_exists($result->parameters, 'custom_data') && $result->parameters->custom_data === $value, 'Lost custom data on hydration');
            $reserialized = json_decode(json_encode($result->parameters->toArray()), false, 512, JSON_THROW_ON_ERROR);
            checkCustomDataMap($reserialized, $present, $value, $label . ' response');
        }
        $requestCount += 2;
    }
}

// Model PUTs use toArray(): omit null and empty defaults, retaining explicit false/zero values.
foreach ($cases as $name => [$present, $value]) {
    $parameters = new RouteParameters();
    $parameters->route_name = 'Synthetic update';
    $parameters->route_time = 0;
    $parameters->rt = false;
    if ($present) {
        $parameters->custom_data = $value;
    }
    $directFields = get_object_vars($parameters);
    unset($directFields['custom_data']);
    $directJson = json_decode(json_encode($parameters), false, 512, JSON_THROW_ON_ERROR);
    checkCustomDataMap($directJson, $present, $value, 'direct JSON ' . $name);
    $directActualFields = (array)$directJson;
    unset($directActualFields['custom_data']);
    expectCustomData($directActualFields === $directFields, 'Direct model JSON serialization changed');
    $expectedFields = ['rt' => false, 'route_name' => 'Synthetic update', 'route_time' => 0, 'store_route' => true];
    $params = new OptimizationProblemParams();
    $params->optimization_problem_id = 'update-' . $requestCount;
    $params->reoptimize = false;
    $params->setParameters($parameters);
    $before = serialize($params);
    prepareCustomDataResponse('{"accepted":true}');
    $result = OptimizationProblem::update($params);
    $wire = checkCustomDataRequest('PUT', ['optimization_problem_id' => $params->optimization_problem_id, 'reoptimize' => '0']);
    checkCustomDataMap($wire->parameters, $present, $value, 'V4 PUT ' . $name);
    $actualFields = (array)$wire->parameters;
    unset($actualFields['custom_data']);
    ksort($actualFields);
    ksort($expectedFields);
    expectCustomData(
        $actualFields === $expectedFields && $wire->addresses === [],
        'Model PUT must retain set public fields and omit null or empty defaults'
    );
    expectCustomData($result === ['accepted' => true], 'Unexpected PUT response');
    expectCustomData(serialize($params) === $before && $params->parameters === $parameters, 'PUT changed caller-owned data');
    ++$requestCount;
}

// The documented partial updates must leave vehicle, zones and other settings untouched.
foreach ([['shift' => 'day'], new stdClass()] as $map) {
    prepareCustomDataResponse('{"accepted":true}');
    OptimizationProblem::update(['optimization_problem_id' => 'partial-update', 'parameters' => ['custom_data' => $map]]);
    checkCustomDataRequest('PUT', ['optimization_problem_id' => 'partial-update']);
    expectCustomData(
        $GLOBALS['customDataRequest'][CURLOPT_POSTFIELDS] === json_encode(['parameters' => ['custom_data' => (object)$map]]),
        'Partial update changed the map or included unrelated fields'
    );
    ++$requestCount;
}

// Raw array/stdClass parameters remain caller-controlled passthrough inputs.
foreach (['null', 'numeric keys', 'empty map'] as $name) {
    $fields = ['route_name' => 'Raw ' . $name, 'optimize' => null, 'advanced_constraints' => [], 'custom_data' => $cases[$name][1]];
    foreach ([$fields, (object)$fields] as $parameters) {
        $params = ['optimization_problem_id' => 'raw-' . $requestCount, 'parameters' => $parameters];
        $before = serialize($params);
        prepareCustomDataResponse('{"accepted":true}');
        OptimizationProblem::update($params);
        checkCustomDataRequest('PUT', ['optimization_problem_id' => $params['optimization_problem_id']]);
        expectCustomData($GLOBALS['customDataRequest'][CURLOPT_POSTFIELDS] === json_encode(['parameters' => $parameters]), 'Raw PUT serialization changed');
        expectCustomData(serialize($params) === $before, 'Raw PUT changed caller-owned data');
        ++$requestCount;
    }
}

class CustomDataParameterSubclass extends RouteParameters
{
    public $public_extension = 'public fixture value';
    protected $protected_extension = 'protected fixture value';
    private $private_extension = 'private fixture value';
}

$parameters = new CustomDataParameterSubclass();
$parameters->custom_data = ['team' => 'offline'];
$params = ['optimization_problem_id' => 'subclass-update', 'parameters' => $parameters];
$before = serialize($params);
prepareCustomDataResponse('{"accepted":true}');
OptimizationProblem::update($params);
$wire = checkCustomDataRequest('PUT', ['optimization_problem_id' => 'subclass-update']);
expectCustomData($wire->parameters->public_extension === 'public fixture value', 'Public subclass extension was lost');
expectCustomData(!property_exists($wire->parameters, 'protected_extension') && !property_exists($wire->parameters, 'private_extension'), 'Nonpublic subclass fields escaped');
$expectedFields = ['public_extension' => 'public fixture value', 'store_route' => true];
$actualFields = (array)$wire->parameters;
unset($actualFields['custom_data']);
ksort($expectedFields);
ksort($actualFields);
expectCustomData($actualFields === $expectedFields && serialize($params) === $before, 'Subclass serialization or caller data changed');
checkCustomDataMap($wire->parameters, true, ['team' => 'offline'], 'subclass PUT');
$directJson = json_decode(json_encode($parameters), false, 512, JSON_THROW_ON_ERROR);
checkCustomDataMap($directJson, true, ['team' => 'offline'], 'subclass direct JSON');
expectCustomData(
    $directJson->public_extension === 'public fixture value'
    && !property_exists($directJson, 'protected_extension') && !property_exists($directJson, 'private_extension')
    && property_exists($directJson, 'optimize') && $directJson->optimize === null
    && $directJson->advanced_constraints === [],
    'Direct subclass JSON visibility or unrelated defaults changed'
);
++$requestCount;

$routeFields = RouteParametersV5::getAllProperties();
expectCustomData(in_array('route_name', $routeFields, true) && !in_array('custom_data', $routeFields, true), 'Optimization custom data leaked into V5 route update fields');

// Keep one error case at the custom-data public update boundary.
$errorBody = '{"error":"Synthetic custom data rejection"}';
$params = ['optimization_problem_id' => 'error-update', 'parameters' => RouteParameters::fromArray(['custom_data' => ['team' => 'offline']])];
prepareCustomDataResponse($errorBody, 422);

try {
    OptimizationProblem::update($params);
    throw new RuntimeException('Expected PUT ApiError');
} catch (ApiError $error) {
    expectCustomData(
        $error->getCode() === 422 && $error->getSource() === $errorBody
        && $error->getMessage() === 'Synthetic custom data rejection',
        'PUT ApiError changed'
    );
}
checkCustomDataRequest('PUT', ['optimization_problem_id' => 'error-update']);
++$requestCount;

restore_error_handler();
echo 'Optimization custom data: ' . $requestCount . ' offline requests checked.' . PHP_EOL;
