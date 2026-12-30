<?php

$directory = sys_get_temp_dir() . '/r4m-telematics-examples-' . bin2hex(random_bytes(8));
if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Cannot create fixture directory');
}
$record = $directory . '/request.json';
$environment = [
    'ROUTE4ME_API_KEY' => 'fixture-account-key',
    'ROUTE4ME_TELEMATICS_API_TOKEN' => 'fixture api token&value',
    'ROUTE4ME_TELEMATICS_CONNECTION_TOKEN' => 'fixture connection token?#',
    'ROUTE4ME_TELEMATICS_VENDOR_ID' => '7',
    'ROUTE4ME_TELEMATICS_CONNECTION_NAME' => 'Fixture connection',
    'ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE' => '60',
    'ROUTE4ME_TELEMATICS_MEMBER_ID' => '42',
    'ROUTE4ME_TELEMATICS_VENDOR_ACCOUNT_ID' => 'fixture-vendor-account',
    'ROUTE4ME_TELEMATICS_VENDOR_USERNAME' => 'fixture-vendor-user',
    'ROUTE4ME_TELEMATICS_VENDOR_PASSWORD' => 'fixture-vendor-password',
    'ROUTE4ME_TELEMATICS_VENDOR_HOST' => 'https://vendor.invalid',
    'ROUTE4ME_TELEMATICS_VENDOR_API_KEY' => 'fixture-vendor-key',
];

function runTelematicsExample($file, array $environment, $record, $status, $body)
{
    if (is_file($record)) {
        unlink($record);
    }
    $environment['R4M_EXAMPLE_FIXTURE_RECORD'] = $record;
    $environment['R4M_EXAMPLE_FIXTURE_STATUS'] = (string)$status;
    $environment['R4M_EXAMPLE_FIXTURE_BODY'] = $body;
    $process = proc_open(
        [
            PHP_BINARY,
            '-d', 'auto_prepend_file=' . __DIR__ . '/fixtures/telematics-example-transport.php',
            __DIR__ . '/../examples/TelematicsGateway/' . $file . '.php',
        ],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        $environment
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Cannot start offline example');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $errorOutput = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    $data = is_file($record) ? json_decode(file_get_contents($record), true) : null;
    if (!is_array($data)) {
        throw new RuntimeException('Offline example did not record its requests');
    }
    foreach ([
        'fixture-account-key', 'fixture api token&value', 'fixture connection token?#',
        'fixture-vendor-account', 'fixture-vendor-user', 'fixture-vendor-password', 'fixture-vendor-key', 'PRIVATE_FIXTURE_VALUE',
    ] as $privateValue) {
        if (strpos($output . $errorOutput, $privateValue) !== false) {
            throw new RuntimeException('Example printed private fixture data');
        }
    }
    if ($data['api_key'] !== 'unrelated-fixture-key' || $data['base_url'] !== 'https://unrelated.invalid') {
        throw new RuntimeException('Example did not restore prior SDK configuration');
    }

    return [$exitCode, $output, $errorOutput, $data['requests']];
}

$tokenQuery = ['api_token' => $environment['ROUTE4ME_TELEMATICS_API_TOKEN']];
$connectionQuery = $tokenQuery + ['connection_token' => $environment['ROUTE4ME_TELEMATICS_CONNECTION_TOKEN']];
$createBody = [
    'account_id' => 'fixture-vendor-account', 'username' => 'fixture-vendor-user',
    'password' => 'fixture-vendor-password', 'host' => 'https://vendor.invalid',
    'api_key' => 'fixture-vendor-key', 'vendor_id' => 7, 'name' => 'Fixture connection',
    'vehicle_position_refresh_rate' => 60,
];
$cases = [
    ['GetConnections', 'GET', $tokenQuery, null, 'Connection listing'],
    ['GetConnection', 'GET', $connectionQuery, null, 'Connection lookup'],
    ['CreateConnection', 'POST', $tokenQuery, $createBody, 'Connection creation'],
    ['UpdateConnection', 'PUT', $connectionQuery, 'name=Fixture+connection', 'Connection update'],
    ['DeleteConnection', 'DELETE', $connectionQuery, null, 'Connection deletion'],
    ['RegisterMember', 'GET', ['member_id' => '42'], null, 'Member registration'],
];

try {
    foreach ($cases as [$file, $method, $expectedQuery, $expectedBody, $label]) {
        foreach ([['id' => 1, 'api_token' => 'PRIVATE_FIXTURE_VALUE', 'password' => 'PRIVATE_FIXTURE_VALUE'], []] as $fixture) {
            [$exitCode, $output, $errorOutput, $requests] = runTelematicsExample($file, $environment, $record, 200, json_encode($fixture));
            $expectedOutput = $label . ($fixture === [] ? ' returned no data.' : ' response received; private details are not displayed.') . PHP_EOL;
            if ($exitCode !== 0 || $output !== $expectedOutput || $errorOutput !== '' || count($requests) !== 1) {
                throw new RuntimeException('Unexpected successful example result for ' . $file);
            }
            $options = $requests[0];
            $url = parse_url($options[CURLOPT_URL]);
            parse_str($url['query'], $query);
            ksort($query);
            ksort($expectedQuery);
            $path = $file === 'RegisterMember' ? '/api.v4/telematics/register.php' : '/api.v4/telematics/connections.php';
            $verb = $options[CURLOPT_CUSTOMREQUEST] ?? (!empty($options[CURLOPT_POST]) ? 'POST' : 'GET');
            $body = $options[CURLOPT_POSTFIELDS] ?? null;
            $authorization = array_values(array_filter($options[CURLOPT_HTTPHEADER] ?? [], static function ($header) {
                return stripos($header, 'authorization:') === 0;
            }));
            $expectedAuthorization = $file === 'RegisterMember' ? ['Authorization: Bearer fixture-account-key'] : [];
            if ($url['scheme'] !== 'https' || $url['host'] !== 'api.route4me.com' || $url['path'] !== $path
                || $query !== $expectedQuery || $verb !== $method || $body !== $expectedBody
                || $authorization !== $expectedAuthorization) {
                throw new RuntimeException('Unexpected offline request for ' . $file);
            }
            if ($file === 'CreateConnection' && !in_array('Content-Type: multipart/form-data', $options[CURLOPT_HTTPHEADER], true)) {
                throw new RuntimeException('Connection creation did not use multipart form fields');
            }
            if ($file === 'UpdateConnection' && !in_array('Content-Type: application/x-www-form-urlencoded', $options[CURLOPT_HTTPHEADER], true)) {
                throw new RuntimeException('Connection update did not use a URL-encoded form');
            }
        }
        [$exitCode, $output, $errorOutput, $requests] = runTelematicsExample($file, $environment, $record, 403, '{"error":"PRIVATE_FIXTURE_VALUE"}');
        if ($exitCode !== 1 || $output !== '' || $errorOutput !== 'Request failed with HTTP status 403.' . PHP_EOL || count($requests) !== 1) {
            throw new RuntimeException('Unexpected API-error handling for ' . $file);
        }
        [$exitCode, $output, $errorOutput, $requests] = runTelematicsExample($file, [], $record, 200, '{}');
        if ($exitCode !== 1 || $requests !== [] || $output !== '' || strpos($errorOutput, 'Set ROUTE4ME_') !== 0) {
            throw new RuntimeException('Missing inputs did not stop example ' . $file);
        }
    }

    // Missing mutation targets or names must not trigger a request.
    foreach ([
        ['DeleteConnection', 'ROUTE4ME_TELEMATICS_CONNECTION_TOKEN'],
        ['UpdateConnection', 'ROUTE4ME_TELEMATICS_CONNECTION_TOKEN'],
        ['UpdateConnection', 'ROUTE4ME_TELEMATICS_CONNECTION_NAME'],
        ['CreateConnection', 'ROUTE4ME_TELEMATICS_CONNECTION_NAME'],
        ['CreateConnection', 'ROUTE4ME_TELEMATICS_VENDOR_ID'],
        ['CreateConnection', 'ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE'],
        ['RegisterMember', 'ROUTE4ME_TELEMATICS_MEMBER_ID'],
    ] as [$file, $missing]) {
        $input = $environment;
        unset($input[$missing]);
        [$exitCode, $output, $errorOutput, $requests] = runTelematicsExample($file, $input, $record, 200, '{}');
        if ($exitCode !== 1 || $requests !== [] || strpos($errorOutput, $missing) === false) {
            throw new RuntimeException('Mutation did not require its explicit input');
        }
    }
    foreach (['CreateConnection' => 'ROUTE4ME_TELEMATICS_VENDOR_ID', 'RegisterMember' => 'ROUTE4ME_TELEMATICS_MEMBER_ID'] as $file => $field) {
        foreach (['0', '-1', 'not-an-id'] as $invalid) {
            $input = $environment;
            $input[$field] = $invalid;
            [$exitCode, $output, $errorOutput, $requests] = runTelematicsExample($file, $input, $record, 200, '{}');
            if ($exitCode !== 1 || $requests !== [] || $output !== '' || $errorOutput !== $field . ' must be a positive integer.' . PHP_EOL) {
                throw new RuntimeException('Mutation did not reject an invalid identifier');
            }
        }
    }
    foreach (['59', '1000', '60.5'] as $invalidRate) {
        $input = $environment;
        $input['ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE'] = $invalidRate;
        [$exitCode, $output, $errorOutput, $requests] = runTelematicsExample('CreateConnection', $input, $record, 200, '{}');
        if ($exitCode !== 1 || $requests !== [] || strpos($errorOutput, 'ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE') === false) {
            throw new RuntimeException('Creation did not reject an invalid refresh interval');
        }
    }
    $input = $environment;
    $input['ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE'] = '999';
    foreach (['ACCOUNT_ID', 'USERNAME', 'PASSWORD', 'HOST', 'API_KEY'] as $field) {
        unset($input['ROUTE4ME_TELEMATICS_VENDOR_' . $field]);
    }
    [$exitCode, $output, $errorOutput, $requests] = runTelematicsExample('CreateConnection', $input, $record, 201, '{"id":1}');
    if ($exitCode !== 0 || $errorOutput !== '' || count($requests) !== 1
        || $requests[0][CURLOPT_POSTFIELDS] !== ['vendor_id' => 7, 'name' => 'Fixture connection', 'vehicle_position_refresh_rate' => 999]) {
        throw new RuntimeException('Creation sent unspecified vendor credentials');
    }
    [$exitCode, $output, $errorOutput] = runTelematicsExample('DeleteConnection', $environment, $record, 204, '');
    if ($exitCode !== 0 || $output !== 'Connection deletion completed without response data.' . PHP_EOL || $errorOutput !== '') {
        throw new RuntimeException('No-content deletion was not reported correctly');
    }
    [$exitCode, $output, $errorOutput] = runTelematicsExample('CreateConnection', $environment, $record, 200, '{"status":false}');
    if ($exitCode !== 1 || $output !== '' || $errorOutput === '') {
        throw new RuntimeException('Unconfirmed mutation was reported as successful');
    }
} finally {
    if (is_file($record)) {
        unlink($record);
    }
    rmdir($directory);
}
