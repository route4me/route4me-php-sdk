<?php

namespace Route4Me\Examples\V5\Notes;

use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Notes\Notes;
use Throwable;

require_once __DIR__ . '/../../../vendor/autoload.php';

function requiredEnvironment($name)
{
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        throw new InvalidArgumentException('Set ' . $name . ' before running this example.');
    }

    return $value;
}

function environmentArray($name)
{
    $json = requiredEnvironment($name);
    $value = json_decode($json);
    if (!is_array($value) || json_last_error() !== JSON_ERROR_NONE) {
        throw new InvalidArgumentException($name . ' must contain a JSON array.');
    }

    return json_decode($json, true);
}

function runExample(callable $operation)
{
    $previousKey = Route4Me::getApiKey();

    try {
        Route4Me::setApiKey(requiredEnvironment('ROUTE4ME_API_KEY'));
        $result = $operation(new Notes());
        if ($result === false || (is_array($result) && ($result['status'] ?? null) === false)) {
            fwrite(STDERR, 'The operation was not confirmed.' . PHP_EOL);

            return 1;
        }
        if ($result === null || $result === [] || (is_array($result) && ($result['data'] ?? null) === [])) {
            echo 'The request returned no data.' . PHP_EOL;
        } elseif ($result === true) {
            echo 'The request completed without response data.' . PHP_EOL;
        } else {
            echo 'Response received; note contents and private details are not displayed.' . PHP_EOL;
        }

        return 0;
    } catch (InvalidArgumentException $error) {
        fwrite(STDERR, $error->getMessage() . PHP_EOL);

        return 1;
    } catch (ApiError $error) {
        fwrite(STDERR, 'Request failed with HTTP status ' . $error->getCode() . '.' . PHP_EOL);

        return 1;
    } catch (Throwable $error) {
        fwrite(STDERR, 'Example failed; private response details are not displayed.' . PHP_EOL);

        return 1;
    } finally {
        Route4Me::setApiKey($previousKey);
    }
}
