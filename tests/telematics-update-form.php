<?php

use Route4Me\Enum\Endpoint;
use Route4Me\Route4Me;
use Route4Me\TelematicsGateway\TelematicsConnection;
use Route4Me\TelematicsGateway\TelematicsConnectionParameters;

require __DIR__ . '/fixtures/telematics-example-transport.php';

putenv('R4M_EXAMPLE_FIXTURE_BODY={"id":7,"name":"saved"}');
putenv('R4M_EXAMPLE_FIXTURE_STATUS=200');
$params = ['account_id' => '0007', 'username' => 'A+B', 'password' => 'a&=?', 'host' => null,
    'name' => '東京 / A', 'vehicle_position_refresh_rate' => 0, 'connection_token' => 'ignored', 'id' => 7];
$expected = 'account_id=0007&username=A%2BB&password=a%26%3D%3F&name=%E6%9D%B1%E4%BA%AC+%2F+A&vehicle_position_refresh_rate=0';
$connection = new TelematicsConnection();
foreach ([$params, TelematicsConnectionParameters::fromArray($params)] as $input) {
    $reply = $connection->updateTelematicsConnection('fixture api', 'fixture/?', $input);
    $request = array_pop($GLOBALS['exampleRequests']);
    if ($reply !== ['id' => 7, 'name' => 'saved'] || $request[CURLOPT_CUSTOMREQUEST] !== 'PUT'
        || $request[CURLOPT_URL] !== Route4Me::getBaseUrl() . Endpoint::TELEMATICS_CONNECTION
            . '?api_token=fixture+api&connection_token=fixture%2F%3F'
        || $request[CURLOPT_POSTFIELDS] !== $expected
        || !in_array('Content-Type: application/x-www-form-urlencoded', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer unrelated-fixture-key', $request[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Telematics update fields, method, result or request target changed');
    }
}

foreach (['PUT', 'DELETE'] as $method) {
    $body = ['id' => '0007', 'active' => false];
    Route4Me::makeRequst(['url' => '/fixture', 'method' => $method, 'body' => $body]);
    $request = array_pop($GLOBALS['exampleRequests']);
    if ($request[CURLOPT_CUSTOMREQUEST] !== $method || $request[CURLOPT_POSTFIELDS] !== '{"id":"0007","active":false}') {
        throw new RuntimeException('Default JSON request body changed');
    }
}
