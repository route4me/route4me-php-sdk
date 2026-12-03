<?php

use Route4Me\Members\LegacyMembers;
use Route4Me\Route4Me;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

function runLegacyMemberExample(array $arguments) : int
{
    $command = $arguments[1] ?? '';
    $input = $arguments[2] ?? '';
    $output = $arguments[3] ?? '';
    $apiKey = getenv('ROUTE4ME_API_KEY');
    if (count($arguments) !== 4 || !in_array($command, ['update', 'delete'], true)
        || !is_file($input) || !is_readable($input) || $output === '' || !$apiKey
    ) {
        fwrite(STDERR, 'Usage: ROUTE4ME_API_KEY=... php examples/Members/LegacyMembers.php update|delete PAYLOAD_JSON NEW_OUTPUT_FILE' . PHP_EOL);
        fwrite(STDERR, 'The JSON object must contain member_id. Both commands change a member; successful response bytes are saved to a new file.' . PHP_EOL);

        return 2;
    }

    $handle = null;
    $createdOutput = false;

    try {
        $payload = json_decode(file_get_contents($input), false, 512, JSON_THROW_ON_ERROR);
        if (!$payload instanceof stdClass) {
            throw new InvalidArgumentException('Expected a JSON object.');
        }
        // Exclusive creation checks the destination before sending the mutation.
        $handle = @fopen($output, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Cannot create the output file.');
        }
        $createdOutput = true;
        Route4Me::setApiKey($apiKey);
        $response = $command === 'update' ? LegacyMembers::update($payload) : LegacyMembers::delete($payload);
        $offset = 0;
        while ($offset < strlen($response)) {
            $written = fwrite($handle, substr($response, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('Cannot write the response.');
            }
            $offset += $written;
        }
        if (!fflush($handle)) {
            throw new RuntimeException('Cannot flush the response.');
        }
        if (!fclose($handle)) {
            throw new RuntimeException('Cannot close the response file.');
        }
        $handle = null;
        echo 'Legacy member response saved.' . PHP_EOL;

        return 0;
    } catch (Throwable $error) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        if ($createdOutput) {
            unlink($output);
        }
        // API error bodies can contain account data; do not print them.
        fwrite(STDERR, 'Legacy member request or response-file handling failed.' . PHP_EOL);

        return 1;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(runLegacyMemberExample($argv));
}
