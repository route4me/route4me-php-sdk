<?php

namespace Route4Me;

use CURLFile;
use ErrorException;
use InvalidArgumentException;
use Route4Me\Depot\DepotApi;
use Route4Me\Exception\ApiError;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

// All transport calls, including the example, are intercepted before any network use.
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
    $GLOBALS['simulationRequests'][] = $handle->options;

    return $GLOBALS['simulationResponse'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected simulation info option');
    }

    return $GLOBALS['simulationCode'];
}

function curl_error($handle)
{
    return 'Offline simulation transport failure';
}

function curl_close($handle)
{
}

function inspectSimulation(array $fields, string $depotsFile, string $locationsFile)
{
    if (count($GLOBALS['simulationRequests']) !== 1) {
        throw new RuntimeException('Simulation must submit exactly one request without polling');
    }
    $request = $GLOBALS['simulationRequests'][0];
    if ($request[CURLOPT_URL] !== 'https://apps.route4me.com/depots/api/v0.1/optimization/'
        || ($request[CURLOPT_POST] ?? null) !== 1 || isset($request[CURLOPT_CUSTOMREQUEST])
        || isset($request[CURLOPT_POSTREDIR]) || $request[CURLOPT_FOLLOWLOCATION] !== false
        || $request[CURLOPT_SSL_VERIFYPEER] !== true || $request[CURLOPT_SSL_VERIFYHOST] !== 2
        || $request[CURLOPT_HTTPHEADER] !== ['User-Agent: Route4Me php-sdk', 'Content-Type: multipart/form-data', 'Accept: application/json']
        || Route4Me::getBaseUrl() !== 'https://caller.invalid' || Route4Me::getApiKey() !== 'offline +/?=&') {
        throw new RuntimeException('Simulation URL, method, auth scope, redirects or shared configuration changed');
    }
    $body = $request[CURLOPT_POSTFIELDS];
    if (!is_array($body) || count($body) !== count($fields) + 3 || $body['simulation.api_key'] !== 'offline +/?=&') {
        throw new RuntimeException('Simulation body credentials or field count changed');
    }
    foreach ($fields as $name => $value) {
        if (!array_key_exists('simulation.' . $name, $body) || $body['simulation.' . $name] !== $value) {
            throw new RuntimeException('Simulation text value or dotted field name changed');
        }
    }
    foreach (['depots' => $depotsFile, 'locations' => $locationsFile] as $name => $path) {
        $upload = $body['simulation.' . $name] ?? null;
        if (!($upload instanceof CURLFile) || $upload->getFilename() !== realpath($path)
            || $upload->getPostFilename() !== basename($path) || $upload->getMimeType() !== 'application/octet-stream'
            || file_get_contents($upload->getFilename()) !== $GLOBALS['simulationFileBytes'][$name]) {
            throw new RuntimeException('Simulation file field, basename or bytes changed');
        }
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    return false;
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$depotsFile = tempnam(sys_get_temp_dir(), 'depot-offline-');
$locationsFile = tempnam(sys_get_temp_dir(), 'locations-offline-');
$settingsFile = tempnam(sys_get_temp_dir(), 'simulation-settings-');
$simulationFileBytes = ['depots' => "id,name\r\n1,North\r\n", 'locations' => "id,name\n2,雪\n"];
$oldEnvironmentKey = getenv('ROUTE4ME_API_KEY');
$simulationRequests = [];
$fields = [
    'fuel' => '0.000', 'miles' => '0', 'work_days' => '5', 'cost_per_vehicle_per_hour' => '0.00',
    'cost_per_driver_per_hour' => '1.25', 'labor_peak_season' => '0', 'hours' => '8', 'drivers' => '1',
    'avg_time' => '2', 'peak_season_start' => '', 'peak_season_stop' => '',
    'vehicle_cost_per_time_period' => '0', 'departure_day' => '1', 'departure_time' => '00:00', 'name' => '雪 +&,',
];

try {
    file_put_contents($depotsFile, $simulationFileBytes['depots']);
    file_put_contents($locationsFile, $simulationFileBytes['locations']);
    file_put_contents($settingsFile, json_encode($fields));
    Route4Me::setBaseUrl('https://caller.invalid');
    Route4Me::setApiKey('offline +/?=&');
    foreach ([$fields, ['name' => ''], []] as $input) {
        $before = serialize($input);
        foreach ([201, 200] as $simulationCode) {
            $simulationRequests = [];
            $response = ['result' => ['job' => 'offline-job'], 'extra' => ['value' => 0, 'enabled' => false]];
            $simulationResponse = json_encode($response);
            if (DepotApi::createSimulation($depotsFile, $locationsFile, $input) !== $response || serialize($input) !== $before) {
                throw new RuntimeException('Simulation response or caller settings changed');
            }
            inspectSimulation($input, $depotsFile, $locationsFile);
        }
    }
    foreach (['', "accepted\n", "\x00\xff"] as $simulationResponse) {
        $simulationRequests = [];
        if (DepotApi::createSimulation($depotsFile, $locationsFile) !== $simulationResponse) {
            throw new RuntimeException('Simulation non-JSON response changed');
        }
        inspectSimulation([], $depotsFile, $locationsFile);
    }
    foreach ([
        [400, '{"error":"Offline invalid settings"}', 'Offline invalid settings'],
        [403, '{"errors":["Offline denied"]}', 'Offline denied'],
        [200, '{"errors":["Offline API failure"]}', 'Offline API failure'],
        [307, 'Offline redirect', 'Offline redirect'],
        [0, false, 'Offline simulation transport failure'],
    ] as [$simulationCode, $simulationResponse, $message]) {
        $simulationRequests = [];

        try {
            DepotApi::createSimulation($depotsFile, $locationsFile, $fields);
            throw new RuntimeException('Missing simulation failure');
        } catch (ApiError $error) {
            if ($error->getCode() !== $simulationCode || $error->getMessage() !== $message
                || $error->getSource() !== ($simulationResponse === false ? '' : $simulationResponse)) {
                throw new RuntimeException('Simulation error details changed', 0, $error);
            }
        }
        inspectSimulation($fields, $depotsFile, $locationsFile);
    }

    foreach (['', $depotsFile . '-missing', sys_get_temp_dir(), 'https://offline.invalid/file.csv', 'php://memory', "bad\0path"] as $invalidFile) {
        foreach ([[$invalidFile, $locationsFile], [$depotsFile, $invalidFile]] as $paths) {
            $simulationRequests = [];

            try {
                DepotApi::createSimulation($paths[0], $paths[1]);
                throw new RuntimeException('Invalid simulation file was accepted');
            } catch (InvalidArgumentException $error) {
                if ($simulationRequests !== []) {
                    throw new RuntimeException('Invalid simulation file reached transport');
                }
            }
        }
    }
    foreach ([['api_key' => 'ignored'], ['depots' => 'ignored'], ['locations' => 'ignored'], ['simulation.fuel' => '1'], ['unknown' => '1'], ['fuel' => 0], ['name' => null], ['name' => []]] as $invalidFields) {
        $simulationRequests = [];

        try {
            DepotApi::createSimulation($depotsFile, $locationsFile, $invalidFields);
            throw new RuntimeException('Invalid simulation settings were accepted');
        } catch (InvalidArgumentException $error) {
            if ($simulationRequests !== []) {
                throw new RuntimeException('Invalid simulation settings reached transport');
            }
        }
    }
    foreach (['', null, false] as $invalidKey) {
        Route4Me::setApiKey($invalidKey);
        $simulationRequests = [];

        try {
            DepotApi::createSimulation($depotsFile, $locationsFile);
            throw new RuntimeException('Missing simulation key was accepted');
        } catch (InvalidArgumentException $error) {
            if ($simulationRequests !== []) {
                throw new RuntimeException('Missing simulation key reached transport');
            }
        }
    }
    Route4Me::setApiKey('offline +/?=&');
    $simulationCode = 201;
    $simulationResponse = '{"result":{"job":"offline-example"}}';
    putenv('ROUTE4ME_API_KEY=offline +/?=&');
    require_once __DIR__ . '/../examples/Depot/CreateSimulation.php';
    foreach ([[$depotsFile, $locationsFile], [$depotsFile, $locationsFile, $settingsFile]] as $arguments) {
        $simulationRequests = [];
        ob_start();

        try {
            $status = \runDepotSimulationExample(array_merge(['CreateSimulation.php'], $arguments));
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($status !== 0 || $output !== 'Depot simulation response received.' . PHP_EOL) {
            throw new RuntimeException('Simulation example failed or printed response data');
        }
        inspectSimulation(count($arguments) === 3 ? $fields : [], $depotsFile, $locationsFile);
    }
    $simulationRequests = [];
    if (\runDepotSimulationExample(['CreateSimulation.php', $depotsFile, $locationsFile, 'https://offline.invalid/settings']) !== 1
        || $simulationRequests !== []) {
        throw new RuntimeException('Example accepted a remote settings file');
    }

    // The shared redirect option is opt-in; normal JSON POST behavior remains intact.
    Route4Me::setApiKey('ordinary-account-key');
    $simulationCode = 200;
    $simulationResponse = '{"ok":true}';
    $simulationRequests = [];
    if (Route4Me::makeRequst(['url' => '/ordinary', 'method' => 'POST', 'body' => ['value' => 0]]) !== ['ok' => true]) {
        throw new RuntimeException('Default JSON response changed');
    }
    $ordinary = $simulationRequests[0];
    if ($ordinary[CURLOPT_URL] !== 'https://caller.invalid/ordinary' || $ordinary[CURLOPT_POSTFIELDS] !== '{"value":0}'
        || $ordinary[CURLOPT_FOLLOWLOCATION] !== true || $ordinary[CURLOPT_POSTREDIR] !== 7
        || !in_array('Authorization: Bearer ordinary-account-key', $ordinary[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Default JSON POST, authentication or redirect behavior changed');
    }
    foreach ([true, false] as $follow) {
        $simulationRequests = [];
        Route4Me::makeRequst(['url' => '/file', 'FILE' => $depotsFile, 'body' => [], 'follow_redirects' => $follow]);
        if ($simulationRequests[0][CURLOPT_FOLLOWLOCATION] !== $follow) {
            throw new RuntimeException('Legacy FILE upload ignored the redirect setting');
        }
    }
} finally {
    unlink($depotsFile);
    unlink($locationsFile);
    unlink($settingsFile);
    putenv($oldEnvironmentKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $oldEnvironmentKey);
    restore_error_handler();
}

echo 'Depot simulation checks passed.' . PHP_EOL;
