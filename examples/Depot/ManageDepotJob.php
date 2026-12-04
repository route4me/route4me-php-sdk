<?php

use Route4Me\Depot\DepotApi;
use Route4Me\Route4Me;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

function runDepotJobExample(array $arguments) : int
{
    $command = $arguments[1] ?? '';
    $jobId = $arguments[2] ?? '';
    $outputFile = $arguments[3] ?? '';
    $apiKey = $command === 'delete' ? getenv('ROUTE4ME_API_KEY') : null;
    if (!in_array($command, ['download', 'delete'], true) || trim($jobId) === ''
        || ($command === 'download' && (count($arguments) !== 4 || $outputFile === ''))
        || ($command === 'delete' && (count($arguments) !== 3 || !$apiKey))) {
        fwrite(STDERR, 'Usage: php examples/Depot/ManageDepotJob.php download JOB_ID NEW_OUTPUT_FILE' . PHP_EOL);
        fwrite(STDERR, 'Or: ROUTE4ME_API_KEY=... php examples/Depot/ManageDepotJob.php delete JOB_ID' . PHP_EOL);
        fwrite(STDERR, 'The delete command removes the explicitly selected job.' . PHP_EOL);

        return 2;
    }
    $previousKey = Route4Me::getApiKey();
    $handle = null;

    try {
        if ($command === 'download') {
            // Exclusive creation preserves existing files and checks the path
            // before any request. The downloaded bytes are never printed.
            $handle = @fopen($outputFile, 'xb');
            if ($handle === false) {
                throw new RuntimeException('Cannot create the output file.');
            }
            $bytes = DepotApi::downloadJob($jobId);
            $offset = 0;
            while ($offset < strlen($bytes)) {
                $written = fwrite($handle, substr($bytes, $offset));
                if ($written === false || $written === 0) {
                    throw new RuntimeException('Cannot write the download.');
                }
                $offset += $written;
            }
            fclose($handle);
            echo 'Depot job download saved.' . PHP_EOL;
        } else {
            Route4Me::setApiKey($apiKey);
            $response = DepotApi::deleteJob($jobId);
            // The documented 204 response is true; retain other SDK responses.
            echo 'Depot job deletion response received.' . PHP_EOL;
        }

        return 0;
    } catch (Throwable $error) {
        if (is_resource($handle)) {
            fclose($handle);
            unlink($outputFile);
        }
        fwrite(STDERR, 'Depot job request or file handling failed.' . PHP_EOL);

        return 1;
    } finally {
        Route4Me::setApiKey($previousKey);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(runDepotJobExample($argv));
}
