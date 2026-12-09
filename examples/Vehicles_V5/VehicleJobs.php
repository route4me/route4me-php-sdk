<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Vehicles\Jobs;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY and pass an existing job ID:
// php VehicleJobs.php result JOB_ID
// php VehicleJobs.php status JOB_ID
// Each command performs one read; it does not create or repeatedly poll a job.
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 3) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply result|status JOB_ID.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);

try {
    $jobs = new Jobs();
    if ($argv[1] === 'result') {
        $result = $jobs->getVehicleJobResult($argv[2]);
    } elseif ($argv[1] === 'status') {
        $result = $jobs->getVehicleJobStatus($argv[2]);
    } else {
        throw new BadParam('Unknown vehicle job command.');
    }
    // Inspect $result without logging private job or account data.
    echo 'Vehicle job response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Vehicle job request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'Supply result|status and a nonempty job ID.' . PHP_EOL);
    exit(1);
}
